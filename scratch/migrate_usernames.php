<?php
require_once 'api/database.php';

$pdo = getDB(); // This triggers ensureSchemaConsistency and adds the column if missing

echo "Ensuring every customer has a username...\n";

// 1. Sync from existing users
$pdo->exec("
    UPDATE customers c 
    JOIN users u ON c.id = u.customer_id AND u.role = 'customer' 
    SET c.username = u.username 
    WHERE c.username IS NULL
");

// 2. Generate usernames for those still missing
$stmt = $pdo->query("SELECT id, first_name, last_name FROM customers WHERE username IS NULL");
$missing = $stmt->fetchAll();

foreach ($missing as $m) {
    $base = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $m['first_name']));
    if (empty($base)) $base = "user";
    $username = $base . $m['id'];
    
    // Ensure uniqueness
    $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    if ($check->fetch()) {
        $username = $base . uniqid();
    }

    echo "Assigning username '@$username' to customer ID {$m['id']} ({$m['first_name']} {$m['last_name']})\n";
    
    $upd = $pdo->prepare("UPDATE customers SET username = ? WHERE id = ?");
    $upd->execute([$username, $m['id']]);

    // Create user record if missing
    $user_check = $pdo->prepare("SELECT id FROM users WHERE customer_id = ? AND role = 'customer'");
    $user_check->execute([$m['id']]);
    if (!$user_check->fetch()) {
        echo "Creating user record for customer ID {$m['id']}...\n";
        $hash = password_hash('customer123', PASSWORD_DEFAULT); // Default password
        $ins = $pdo->prepare("INSERT INTO users (customer_id, username, password_hash, role) VALUES (?, ?, ?, 'customer')");
        $ins->execute([$m['id'], $username, $hash]);
    }
}

// 3. Make the column NOT NULL and UNIQUE if possible
try {
    $pdo->exec("ALTER TABLE customers MODIFY COLUMN username VARCHAR(50) NOT NULL");
    $pdo->exec("ALTER TABLE customers ADD UNIQUE (username)");
    echo "Schema updated: customers.username is now NOT NULL and UNIQUE.\n";
} catch (Exception $e) {
    echo "Warning: Could not set NOT NULL or UNIQUE constraint (maybe duplicate usernames exist): " . $e->getMessage() . "\n";
}

echo "Migration complete.\n";
?>
