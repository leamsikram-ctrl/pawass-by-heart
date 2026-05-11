<?php
require_once 'api/database.php';
$pdo = getDB();
echo "BILLS TABLE:\n";
$stmt = $pdo->query("DESCRIBE bills");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

echo "\nPAYMENTS TABLE:\n";
$stmt = $pdo->query("DESCRIBE payments");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));

echo "\nMETER_READINGS TABLE:\n";
$stmt = $pdo->query("DESCRIBE meter_readings");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
