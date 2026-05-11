<?php
require_once 'api/database.php';
$pdo = getDB();

echo "BILLS TABLE SAMPLE:\n";
$stmt = $pdo->query("SELECT * FROM bills LIMIT 3");
while ($row = $stmt->fetch()) {
    print_r($row);
}

echo "\nMETER READINGS SAMPLE:\n";
$stmt = $pdo->query("SELECT * FROM meter_readings LIMIT 3");
while ($row = $stmt->fetch()) {
    print_r($row);
}
