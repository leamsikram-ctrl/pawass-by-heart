<?php
define('BYPASS_AUTH', true);
require_once 'api/database.php';
// Mock session if needed
session_start();
$_SESSION['role'] = 'admin';
$_SESSION['user_id'] = 1;

$pdo = getDB();

// Copy logic from api/admin.php get_overview
        $stats = [];
        $stats['users'] = $pdo->query("SELECT COUNT(*) FROM customers WHERE account_status = 'active'")->fetchColumn();
        $stats['pending'] = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'Pending'")->fetchColumn();
        
        // Total Revenue (Paid bills via Approved payments)
        $revenue = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Approved'")->fetchColumn();
        $stats['revenue'] = $revenue;
        
        // Total Consumption
        $stats['total_consumption'] = $pdo->query("SELECT COALESCE(SUM(consumption), 0) FROM meter_readings")->fetchColumn();
        
        // Unpaid Bills count
        $stats['unpaid_count'] = $pdo->query("SELECT COUNT(id) FROM bills WHERE status != 'Paid'")->fetchColumn();
        
        // Collection Efficiency
        $outstanding_amount = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM bills WHERE status != 'Paid'")->fetchColumn();
        $expected_revenue = $revenue + $outstanding_amount;
        $stats['efficiency'] = $expected_revenue > 0 ? round(($revenue / $expected_revenue) * 100, 2) : 0;
        
        $settings = $pdo->query("SELECT name, value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
        
        $meters = $pdo->query("
            SELECT m.id, m.meter_number, TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as name, u.username,
            COALESCE((SELECT current_reading FROM meter_readings WHERE meter_id = m.id ORDER BY reading_date DESC LIMIT 1), 0) as previous_reading
            FROM meters m
            LEFT JOIN customers c ON m.customer_id = c.id
            LEFT JOIN users u ON c.id = u.customer_id AND u.role = 'customer'
            ORDER BY m.meter_number ASC
        ")->fetchAll();
        
        $pending_bills = $pdo->query("
            SELECT b.id, b.bill_number, TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as name,
            b.total_amount,
            b.status, b.due_date,
            (SELECT COUNT(id) FROM payments p WHERE p.bill_id = b.id AND p.status = 'Pending') as has_pending
            FROM bills b 
            JOIN customers c ON b.customer_id = c.id 
            WHERE b.status != 'Paid'
        ")->fetchAll();

        $complaints = $pdo->query("SELECT cp.id, cp.subject, cp.description, cp.status, cp.created_at, TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as name, c.profile_picture FROM complaints cp JOIN customers c ON cp.customer_id = c.id ORDER BY cp.created_at DESC")->fetchAll();

        $stats['total_meters'] = count($meters);
        $stats['pending_walkins'] = count($pending_bills);
        $stats['open_complaints'] = count(array_filter($complaints, function($c) { return $c['status'] === 'Unresolved'; }));
        $stats['total_collections'] = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE DATE(payment_date) = CURDATE() AND status = 'Approved'")->fetchColumn();
        
        $recent_readings = $pdo->query("
            SELECT b.id as bill_id, b.bill_number, 
                TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as customer_name,
                b.bill_date as reading_date, b.consumption, b.total_amount as bill_amount, b.status as bill_status,
                c.profile_picture, m.meter_number
            FROM bills b
            JOIN customers c ON b.customer_id = c.id
            LEFT JOIN meter_readings mr ON b.reading_id = mr.id
            LEFT JOIN meters m ON mr.meter_id = m.id
            ORDER BY b.bill_date DESC, b.id DESC LIMIT 30
        ")->fetchAll();

        echo json_encode([
            "status" => "success", 
            "stats" => $stats, 
            "recent_readings" => $recent_readings,
            "sample_meter" => isset($meters[0]) ? $meters[0] : null
        ], JSON_PRETTY_PRINT);
