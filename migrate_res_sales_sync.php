<?php
require_once __DIR__ . '/config/database.php';

$db = getDB();

try {
    // 1. Update reservations table
    echo "Updating reservations table...\n";
    
    // Ensure unit_price and total_price exist
    $stmt = $db->query("SHOW COLUMNS FROM reservations LIKE 'total_price'");
    if (!$stmt->fetch()) {
        echo "Adding total_price to reservations...\n";
        $db->exec("ALTER TABLE reservations ADD COLUMN total_price DECIMAL(10,2) NULL AFTER price");
    }

    // Rename 'price' to 'unit_price' if it exists and unit_price doesn't
    $stmt = $db->query("SHOW COLUMNS FROM reservations LIKE 'unit_price'");
    if (!$stmt->fetch()) {
        $stmtPrice = $db->query("SHOW COLUMNS FROM reservations LIKE 'price'");
        if ($stmtPrice->fetch()) {
            echo "Renaming price to unit_price in reservations...\n";
            $db->exec("ALTER TABLE reservations CHANGE COLUMN price unit_price DECIMAL(10,2) NULL");
        } else {
            echo "Adding unit_price to reservations...\n";
            $db->exec("ALTER TABLE reservations ADD COLUMN unit_price DECIMAL(10,2) NULL AFTER category_id");
        }
    }

    // 2. Update sales table
    echo "Updating sales table...\n";
    
    $stmt = $db->query("SHOW COLUMNS FROM sales LIKE 'transaction_type'");
    if (!$stmt->fetch()) {
        echo "Adding transaction_type to sales...\n";
        $db->exec("ALTER TABLE sales ADD COLUMN transaction_type ENUM('direct', 'reservation') DEFAULT 'direct' AFTER payment_method");
    }

    $stmt = $db->query("SHOW COLUMNS FROM sales LIKE 'reservation_id'");
    if (!$stmt->fetch()) {
        echo "Adding reservation_id to sales...\n";
        $db->exec("ALTER TABLE sales ADD COLUMN reservation_id INT NULL AFTER transaction_type");
    }

    echo "Migration completed successfully!";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
