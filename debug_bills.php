<?php
require_once 'api/database.php';
$pdo = getDB();
$stmt = $pdo->query("SELECT id, amount_paid, total_amount, status FROM bills WHERE id = 3");
$row = $stmt->fetch();
echo "BILL 3:\n";
var_dump($row);

echo "\nALL BILLS:\n";
$stmt = $pdo->query("SELECT id, amount_paid, total_amount, status FROM bills");
while($row = $stmt->fetch()) {
    echo "ID: {$row['id']}, Paid: {$row['amount_paid']}, Total: {$row['total_amount']}, Status: {$row['status']}\n";
}
