<?php
require_once 'api/database.php';
$pdo = getDB();
$stmt = $pdo->query("DESCRIBE bills");
while($row = $stmt->fetch()) {
    echo $row['Field'] . " (" . $row['Type'] . ")\n";
}
