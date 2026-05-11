<?php
require_once 'api/database.php';
$pdo = getDB();

try {
    $pdo->beginTransaction();

    // 1. Update amount_paid in bills based on Approved payments
    echo "Syncing amount_paid from payments to bills...\n";
    $pdo->exec("UPDATE bills b SET b.amount_paid = (SELECT COALESCE(SUM(p.amount), 0) FROM payments p WHERE p.bill_id = b.id AND p.status = 'Approved')");

    // 2. Recalculate total_amount if it's inconsistent (amount + arrears + penalty + other_charges)
    // Note: Some systems might have total_amount as a stored column. Let's ensure it's up to date.
    echo "Updating total_amount calculations...\n";
    $pdo->exec("UPDATE bills SET total_amount = amount + arrears + penalty + COALESCE(other_charges, 0)");

    // 3. Update Status based on amount_paid vs total_amount
    echo "Updating bill statuses...\n";
    // Paid
    $stmt1 = $pdo->prepare("UPDATE bills SET status = 'Paid' WHERE amount_paid >= total_amount AND total_amount > 0");
    $stmt1->execute();
    echo "- Marked " . $stmt1->rowCount() . " bills as Paid.\n";

    // Partially Paid
    $stmt2 = $pdo->prepare("UPDATE bills SET status = 'Partially Paid' WHERE amount_paid > 0 AND amount_paid < total_amount");
    $stmt2->execute();
    echo "- Marked " . $stmt2->rowCount() . " bills as Partially Paid.\n";

    // Unpaid
    $stmt3 = $pdo->prepare("UPDATE bills SET status = 'Unpaid' WHERE (amount_paid = 0 OR amount_paid IS NULL) AND total_amount > 0");
    $stmt3->execute();
    echo "- Marked " . $stmt3->rowCount() . " bills as Unpaid.\n";
    
    // 4. Handle edge case: total_amount is 0 (shouldn't happen for real bills)
    $pdo->exec("UPDATE bills SET status = 'Unpaid' WHERE total_amount <= 0");

    $pdo->commit();
    echo "\nDatabase Synchronization Complete!\n";

} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    echo "ERROR: " . $e->getMessage() . "\n";
}
