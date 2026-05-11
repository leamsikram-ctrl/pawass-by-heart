<?php
require_once 'api/database.php';
$pdo = getDB();

$tables = ['customers', 'meters', 'bills', 'payments', 'meter_readings', 'complaints', 'announcements'];
$report = [];

foreach ($tables as $table) {
    try {
        $count = $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn();
        $report[$table] = ["count" => $count];
        if ($count > 0) {
            $report[$table]["sample"] = $pdo->query("SELECT * FROM `$table` LIMIT 1")->fetch();
        }
    } catch (Exception $e) {
        $report[$table] = ["error" => $e->getMessage()];
    }
}

// Check specifically for stats in api/admin.php
$stats = [];
$stats['revenue_approved_payments'] = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Approved'")->fetchColumn();
$stats['total_consumption'] = $pdo->query("SELECT COALESCE(SUM(consumption), 0) FROM meter_readings")->fetchColumn();
$stats['unpaid_bills'] = $pdo->query("SELECT COUNT(id) FROM bills WHERE status != 'Paid'")->fetchColumn();
$stats['today_collections'] = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE(payment_date) = CURDATE() AND status = 'Approved'")->fetchColumn();

header('Content-Type: application/json');
echo json_encode(["report" => $report, "stats" => $stats], JSON_PRETTY_PRINT);
