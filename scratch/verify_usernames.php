<?php
require_once 'config/db.php';

$stmt = $pdo->query("SELECT id, first_name, last_name, username FROM customers");
$customers = $stmt->fetchAll();

echo "Customer Data Check:\n";
foreach ($customers as $c) {
    echo "ID: {$c['id']}, Name: {$c['first_name']} {$c['last_name']}, Username: " . ($c['username'] ?: 'NULL') . "\n";
}
?>
