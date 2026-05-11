<?php
require_once 'config/db.php';

function checkTable($tableName) {
    global $pdo;
    echo "Columns for table: $tableName\n";
    try {
        $stmt = $pdo->query("DESCRIBE $tableName");
        while ($row = $stmt->fetch()) {
            echo "Field: {$row['Field']}, Type: {$row['Type']}, Null: {$row['Null']}, Key: {$row['Key']}, Default: {$row['Default']}\n";
        }
    } catch (Exception $e) {
        echo "Error checking table $tableName: " . $e->getMessage() . "\n";
    }
    echo "\n";
}

checkTable('users');
checkTable('customers');
?>
