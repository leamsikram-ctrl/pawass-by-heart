<?php
require_once 'api/database.php';
$pdo = getDB();

echo "BILLS STATUS COUNTS:\n";
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM bills GROUP BY status");
while ($row = $stmt->fetch()) {
    echo "- {$row['status']}: {$row['count']}\n";
}

echo "\nSAMPLE UNPAID BILLS (if any):\n";
$stmt = $pdo->query("SELECT * FROM bills WHERE status != 'Paid' LIMIT 5");
while ($row = $stmt->fetch()) {
    print_r($row);
}

echo "\nRECENT PAYMENTS:\n";
$stmt = $pdo->query("SELECT * FROM payments ORDER BY payment_date DESC LIMIT 5");
while ($row = $stmt->fetch()) {
    print_r($row);
}
