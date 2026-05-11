<?php
define('DB_HOST', 'localhost');
define('DB_NAME', 'thrift_pos');
define('DB_USER', 'root');
define('DB_PASS', '');

function ensureOwnerAccount(PDO $pdo) {
    static $ownerChecked = false;
    if ($ownerChecked) return;
    $ownerChecked = true;

    try {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = 'owner'");
        $stmt->execute();
        if (!$stmt->fetch()) {
            // Permanent Owner Account: owner / owner123
            $hashedPassword = password_hash('owner123', PASSWORD_BCRYPT);
            $stmtInsert = $pdo->prepare("INSERT INTO users (username, password, role, status) VALUES ('owner', ?, 'admin', 'active')");
            $stmtInsert->execute([$hashedPassword]);
        }
    } catch (PDOException $e) {
        // Skip if table doesn't exist
    }
}

function ensureSalesPaymentMethodColumn(PDO $pdo) {
    static $checked = false;
    if ($checked) {
        return;
    }
    $checked = true;

    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM sales LIKE 'payment_method'");
        $stmt->execute();
        $column = $stmt->fetch();
        if ($column && stripos($column['Type'], 'varchar') === false) {
            $pdo->exec("ALTER TABLE sales MODIFY COLUMN payment_method VARCHAR(50) NOT NULL");
        }
    } catch (PDOException $e) {
        // If table does not exist yet or column cannot be inspected, skip the runtime schema fix.
    }
}

function getDB() {
    try {
        $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        ensureSalesPaymentMethodColumn($pdo);
        ensureOwnerAccount($pdo);
        return $pdo;
    } catch (PDOException $e) {
        die("Connection failed: " . $e->getMessage());
    }
}
