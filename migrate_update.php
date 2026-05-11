<?php
require_once __DIR__ . '/config/database.php';

$db = getDB();

try {
    // MySQL does implicit commit on DDL, so transactions don't work well with ALTER TABLE
    // Removing transaction for DDL part

    // 1. Add stock columns to rack_categories
    echo "Checking stock_total...\n";
    $stmt = $db->query("SHOW COLUMNS FROM rack_categories LIKE 'stock_total'");
    if (!$stmt->fetch()) {
        echo "Adding stock_total...\n";
        $db->exec("ALTER TABLE rack_categories ADD COLUMN stock_total INT NOT NULL DEFAULT 10 AFTER price_tiers");
    }

    echo "Checking stock_available...\n";
    $stmt = $db->query("SHOW COLUMNS FROM rack_categories LIKE 'stock_available'");
    if (!$stmt->fetch()) {
        echo "Adding stock_available...\n";
        $db->exec("ALTER TABLE rack_categories ADD COLUMN stock_available INT NOT NULL DEFAULT 10 AFTER stock_total");
    }

    // 2. Add category_id and price to reservations table
    echo "Checking category_id in reservations...\n";
    $stmt = $db->query("SHOW COLUMNS FROM reservations LIKE 'category_id'");
    if (!$stmt->fetch()) {
        echo "Adding category_id...\n";
        $db->exec("ALTER TABLE reservations ADD COLUMN category_id INT NULL AFTER item_id");
    }

    echo "Checking price in reservations...\n";
    $stmt = $db->query("SHOW COLUMNS FROM reservations LIKE 'price'");
    if (!$stmt->fetch()) {
        echo "Adding price...\n";
        $db->exec("ALTER TABLE reservations ADD COLUMN price DECIMAL(10,2) NULL AFTER category_id");
    }

    // 3. Update existing rack categories to have 10 stock
    echo "Updating stock levels...\n";
    $db->exec("UPDATE rack_categories SET stock_total = 10, stock_available = 10 WHERE stock_total = 0 OR stock_total IS NULL");

    echo "Migration completed successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
