<?php
require_once 'api/database.php';
$pdo = getDB();
echo "USERS TABLE:\n";
$stmt = $pdo->query("DESCRIBE users");
print_r($stmt->fetchAll(PDO::FETCH_ASSOC));
