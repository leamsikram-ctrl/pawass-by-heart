<?php
require_once 'api/database.php';
$pdo = getDB();

echo "CUSTOMERS WITHOUT BILLS:\n";
$stmt = $pdo->query("
    SELECT c.id, TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as name 
    FROM customers c
    LEFT JOIN bills b ON c.id = b.customer_id
    WHERE b.id IS NULL
");
while ($row = $stmt->fetch()) {
    echo "- ID: {$row['id']}, Name: {$row['name']}\n";
}

echo "\nCUSTOMERS WITH BILLS:\n";
$stmt = $pdo->query("
    SELECT c.id, TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as name, COUNT(b.id) as bill_count
    FROM customers c
    JOIN bills b ON c.id = b.customer_id
    GROUP BY c.id
");
while ($row = $stmt->fetch()) {
    echo "- ID: {$row['id']}, Name: {$row['name']}, Bills: {$row['bill_count']}\n";
}
