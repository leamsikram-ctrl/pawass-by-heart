<?php
// dashboards/view_logs.php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    die("Access Denied");
}

require_once '../api/database.php';
$pdo = getDB();

$stmt = $pdo->query("SELECT al.*, u.username FROM activity_logs al JOIN users u ON al.user_id = u.id ORDER BY al.timestamp DESC LIMIT 500");
$db_logs = $stmt->fetchAll();

$legacy_logs = "";
$log_file = '../logs/system_audit.txt';
if (file_exists($log_file)) {
    $legacy_logs .= "--- Legacy System Logs ---\n" . file_get_contents($log_file);
}

$payment_log_file = '../logs/payment_audits.log';
if (file_exists($payment_log_file)) {
    $legacy_logs .= "\n\n--- Legacy Payment Logs ---\n" . file_get_contents($payment_log_file);
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>System Audit Trail - E-PAWASS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>

<body style="background: #f8fafc; padding: 20px;">
    <h2> System Audit Trail</h2>
    <p>Tracks all critical actions taken by admins.</p>

    <div
        style="background: black; color: #10b981; padding: 15px; border-radius: 5px; height: 600px; overflow-y: scroll; font-family: monospace;">
        <?php foreach ($db_logs as $log): ?>
            [<?= $log['timestamp'] ?>] | User: <?= htmlspecialchars($log['username']) ?> (<?= $log['user_id'] ?>) | Action: <?= htmlspecialchars($log['action']) ?> | Table: <?= htmlspecialchars($log['target_table']) ?> (ID: <?= $log['target_id'] ?: 'N/A' ?>) | Desc: <?= htmlspecialchars($log['description']) ?><br>
        <?php endforeach; ?>
        
        <?php if (empty($db_logs)): ?>
            No database logs found yet.<br><br>
        <?php endif; ?>
        
        <?= nl2br(htmlspecialchars($legacy_logs)) ?>
    </div>

    <div style="margin-top: 20px;">
        <a href="admin.php" class="btn btn-secondary">Return to Dashboard</a>
    </div>
</body>

</html>
