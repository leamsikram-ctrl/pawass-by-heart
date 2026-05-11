<?php
// api/reports.php
require_once 'utils.php';

requireAdmin();

// Get monthly report data
try {
    // Total registered users
    $stmt = $pdo->query("SELECT COUNT(*) as total_users FROM users WHERE role = 'user'");
    $totalUsers = $stmt->fetchColumn();

    // Payments collected this month
    $stmt = $pdo->prepare("SELECT SUM(amount) as total_payments, COUNT(*) as total_transactions FROM payments WHERE MONTH(paid_at) = MONTH(CURRENT_DATE()) AND YEAR(paid_at) = YEAR(CURRENT_DATE())");
    $stmt->execute();
    $paymentsSummary = $stmt->fetch();

    // Paid / unpaid bills counts
    $stmt = $pdo->query("SELECT 
            SUM(status = 'paid') as paid_count,
            SUM(status = 'pending') as unpaid_count
        FROM bills");
    $billCounts = $stmt->fetch();

    // Total consumption for this month (sum of consumption for current billing month)
    $stmt = $pdo->prepare("SELECT SUM(consumption) as total_consumption FROM bills WHERE MONTH(created_at) = MONTH(CURRENT_DATE()) AND YEAR(created_at) = YEAR(CURRENT_DATE())");
    $stmt->execute();
    $consumption = $stmt->fetchColumn();

    sendResponse(200, [
        'total_users' => (int)$totalUsers,
        'payments' => [
            'total_amount' => (float)($paymentsSummary['total_payments'] ?: 0),
            'transactions' => (int)($paymentsSummary['total_transactions'] ?: 0)
        ],
        'bills' => [
            'paid' => (int)($billCounts['paid_count'] ?: 0),
            'unpaid' => (int)($billCounts['unpaid_count'] ?: 0)
        ],
        'consumption' => (float)($consumption ?: 0)
    ], 'Monthly report fetched successfully.');
} catch (PDOException $e) {
    sendResponse(500, null, 'Database error: ' . $e->getMessage());
}
?>
