<?php
require_once 'config/db.php';

$stmt = $pdo->query("
    SELECT c.id, c.first_name, c.last_name
    FROM customers c
    LEFT JOIN users u ON c.id = u.customer_id AND u.role = 'customer'
    WHERE u.id IS NULL
");
$missing = $stmt->fetchAll();

echo "Customers missing user records: " . count($missing) . "\n";
foreach ($missing as $m) {
    echo "ID: {$m['id']}, Name: {$m['first_name']} {$m['last_name']}\n";
}
?>
