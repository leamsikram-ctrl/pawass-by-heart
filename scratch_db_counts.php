<?php
require_once 'api/database.php';
$pdo = getDB();

echo "BILLS STATUS COUNTS:\n";
$stmt = $pdo->query("SELECT status, COUNT(*) as count FROM bills GROUP BY status");
while ($row = $stmt->fetch()) {
    echo "- '{$row['status']}': {$row['count']}\n";
}

echo "\nTOTAL BILLS: " . $pdo->query("SELECT COUNT(*) FROM bills")->fetchColumn() . "\n";
