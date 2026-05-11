<?php
require_once __DIR__ . '/config/database.php';

$db = getDB();

try {
    // 1. Create rack_tier_stocks table (DDL)
    $db->exec("CREATE TABLE IF NOT EXISTS rack_tier_stocks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rack_id INT NOT NULL,
        price DECIMAL(10, 2) NOT NULL,
        stock_total INT NOT NULL DEFAULT 10,
        stock_available INT NOT NULL DEFAULT 10,
        stock_reserved INT NOT NULL DEFAULT 0,
        stock_sold INT NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (rack_id) REFERENCES rack_categories(id) ON DELETE CASCADE
    )");

    // 2. Add price_tier_id to reservations table (DDL)
    $stmt = $db->query("SHOW COLUMNS FROM reservations LIKE 'price_tier_id'");
    if (!$stmt->fetch()) {
        $db->exec("ALTER TABLE reservations ADD COLUMN price_tier_id INT NULL AFTER category_id");
    }

    // 3. Migrate existing tiers (DML)
    $db->beginTransaction();
    $racks = $db->query("SELECT id, price_tiers FROM rack_categories")->fetchAll();
    foreach ($racks as $rack) {
        $tiers = json_decode($rack['price_tiers'], true);
        if (is_array($tiers)) {
            foreach ($tiers as $tierPrice) {
                $p = is_array($tierPrice) ? $tierPrice['price'] : $tierPrice;
                
                $stmtCheck = $db->prepare("SELECT id FROM rack_tier_stocks WHERE rack_id = ? AND price = ?");
                $stmtCheck->execute([$rack['id'], $p]);
                if (!$stmtCheck->fetch()) {
                    $stmtInsert = $db->prepare("INSERT INTO rack_tier_stocks (rack_id, price, stock_total, stock_available) VALUES (?, ?, 10, 10)");
                    $stmtInsert->execute([$rack['id'], $p]);
                }
            }
        }
    }
    $db->commit();
    echo "Migration completed successfully!";
} catch (Exception $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    echo "Error: " . $e->getMessage();
}
