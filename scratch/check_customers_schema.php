<?php
require_once 'api/database.php';
$pdo = getDB();
echo "CUSTOMERS TABLE:\n";
$stmt = $pdo->query("DESCRIBE customers");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
