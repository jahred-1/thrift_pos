<?php
require_once __DIR__ . '/config/database.php';

try {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT id, username, password, status FROM users WHERE username = 'owner'");
    $user = $stmt->fetch();

    if ($user) {
        echo "User 'owner' exists.\n";
        echo "ID: " . $user['id'] . "\n";
        echo "Status: " . $user['status'] . "\n";
        if (password_verify('owner123', $user['password'])) {
            echo "Password 'owner123' is CORRECT.\n";
        } else {
            echo "Password 'owner123' is INCORRECT.\n";
        }
    } else {
        echo "User 'owner' DOES NOT exist.\n";
        
        // Let's see all users
        $stmt = $pdo->query("SELECT username FROM users");
        $users = $stmt->fetchAll(PDO::FETCH_COLUMN);
        echo "Current users in DB: " . implode(', ', $users) . "\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
