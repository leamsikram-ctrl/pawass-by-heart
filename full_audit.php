<?php
require_once 'api/database.php';
$pdo = getDB();

echo "ALL CUSTOMERS AND BILL COUNTS:\n";
$stmt = $pdo->query("
    SELECT c.id, TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as name, 
    (SELECT COUNT(*) FROM bills b WHERE b.customer_id = c.id) as bill_count
    FROM customers c
");
while ($row = $stmt->fetch()) {
    echo "- ID: {$row['id']}, Name: '{$row['name']}', Bills: {$row['bill_count']}\n";
}
