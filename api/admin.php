<?php
// api/admin.php
require_once 'database.php';
initSecureSession();

header('Content-Type: application/json');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$action = $_GET['action'] ?? '';
$admin_id = $_SESSION['user_id'];
$pdo = getDB();

function getSettingAsFloat(PDO $pdo, $name, $fallback) {
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE name = ? LIMIT 1");
    $stmt->execute([$name]);
    $value = $stmt->fetchColumn();
    return $value !== false ? (float)$value : (float)$fallback;
}

function parsePositiveMoney($value, $field_name) {
    if (!is_numeric($value)) {
        echo json_encode(["status" => "error", "message" => "Invalid value for $field_name."]);
        exit;
    }
    $amount = round((float)$value, 2);
    if ($amount < 0) {
        echo json_encode(["status" => "error", "message" => "$field_name cannot be negative."]);
        exit;
    }
    return $amount;
}

// Schema consistency is now handled automatically by getDB() in database.php

function resolveCustomerIdForMeter(PDO $pdo, int $meter_id) {
    $stmt = $pdo->prepare("SELECT customer_id FROM meters WHERE id = ?");
    $stmt->execute([$meter_id]);
    $customer_id = $stmt->fetchColumn();
    return $customer_id ? (int)$customer_id : null;
}


if ($action === 'get_customers') {
    $stmt = $pdo->query("
        SELECT c.*, m.meter_number, m.id as meter_id
        FROM customers c
        LEFT JOIN meters m ON c.id = m.customer_id
        ORDER BY c.id DESC
    ");
    $customers = $stmt->fetchAll();
    echo json_encode(["status" => "success", "customers" => $customers]);
    exit;
}

if ($action === 'get_all_meters') {
    $stmt = $pdo->query("
        SELECT m.id, m.meter_number, m.status as meter_status, m.customer_id, m.assigned_date,
               TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as customer_name,
               c.username, c.profile_picture
        FROM meters m
        LEFT JOIN customers c ON m.customer_id = c.id
        ORDER BY m.meter_number ASC
    ");
    $meters = $stmt->fetchAll();
    echo json_encode(["status" => "success", "meters" => $meters]);
    exit;
}


if ($action === 'add_meter') {
    $meter_number = trim($_POST['meter_number'] ?? '');
    if (empty($meter_number)) {
        echo json_encode(["status" => "error", "message" => "Meter number is required."]);
        exit;
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO meters (meter_number, status) VALUES (?, 'active')");
        $stmt->execute([$meter_number]);
        echo json_encode(["status" => "success"]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getCode() == 23000 ? "Meter number already exists." : "Database error."]);
    }
    exit;
}

if ($action === 'assign_meter') {
    $meter_id = (int)($_POST['meter_id'] ?? 0);
    $customer_id = (int)($_POST['customer_id'] ?? 0);
    if (!$meter_id || !$customer_id) {
        echo json_encode(["status" => "error", "message" => "Invalid selection."]);
        exit;
    }
    try {
        $stmt = $pdo->prepare("UPDATE meters SET customer_id = ?, assigned_date = CURDATE() WHERE id = ?");
        $stmt->execute([$customer_id, $meter_id]);
        echo json_encode(["status" => "success"]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_unassigned_meters') {
    $stmt = $pdo->query("SELECT id, meter_number FROM meters WHERE customer_id IS NULL AND status = 'active' ORDER BY meter_number ASC");
    $meters = $stmt->fetchAll();
    echo json_encode(["status" => "success", "meters" => $meters]);
    exit;
}

if ($action === 'get_unassigned_customers') {
    // Customers who do not have a meter assigned in the meters table
    $stmt = $pdo->query("
        SELECT c.id, TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as name, c.username
        FROM customers c
        LEFT JOIN meters m ON c.id = m.customer_id
        WHERE m.id IS NULL
        ORDER BY c.last_name ASC, c.first_name ASC
    ");
    $customers = $stmt->fetchAll();
    echo json_encode(["status" => "success", "customers" => $customers]);
    exit;
}

if ($action === 'get_next_bill_number') {
    $stmt = $pdo->query("SELECT MAX(id) FROM bills");
    $maxId = $stmt->fetchColumn();
    $nextId = $maxId ? $maxId + 1 : 1;
    $bill_number = "INV-" . str_pad($nextId, 6, '0', STR_PAD_LEFT);
    echo json_encode(["status" => "success", "bill_number" => $bill_number]);
    exit;
}

if ($action === 'get_change_requests') {
    ensureChangeRequestsTable($pdo);
    $status = $_GET['status'] ?? 'Pending';
    if (!in_array($status, ['Pending', 'Approved', 'Rejected'], true)) {
        $status = 'Pending';
    }

    $stmt = $pdo->prepare("
        SELECT cr.id, cr.customer_id, cr.account_id, cr.request_type, cr.payload_json, cr.reason, cr.status, cr.requested_at,
               TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) AS customer_name, u.username AS current_username
        FROM change_requests cr
        JOIN customers c ON cr.customer_id = c.id
        LEFT JOIN users u ON u.customer_id = c.id AND u.role = 'customer'
        WHERE cr.status = ?
        ORDER BY cr.requested_at ASC, cr.id ASC
    ");
    $stmt->execute([$status]);
    $requests = $stmt->fetchAll();
    echo json_encode(["status" => "success", "requests" => $requests]);
    exit;
}

if ($action === 'process_change_request') {
    ensureChangeRequestsTable($pdo);
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["status" => "error", "message" => "Invalid request method"]);
        exit;
    }
    $request_id = isset($_POST['request_id']) ? (int)$_POST['request_id'] : 0;
    $action_type = $_POST['action_type'] ?? ''; // approve | reject
    $admin_note = trim($_POST['admin_note'] ?? '');
    if ($request_id <= 0 || !in_array($action_type, ['approve', 'reject'], true)) {
        echo json_encode(["status" => "error", "message" => "Invalid parameters"]);
        exit;
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT * FROM change_requests WHERE id = ? FOR UPDATE");
        $stmt->execute([$request_id]);
        $req = $stmt->fetch();
        if (!$req || $req['status'] !== 'Pending') {
            throw new Exception("Request not found or already processed.");
        }

        if ($action_type === 'approve') {
            $payload = json_decode($req['payload_json'], true);
            if (!is_array($payload)) $payload = [];

            if (!empty($payload['new_contact_number'])) {
                $stmt = $pdo->prepare("UPDATE customers SET contact_number = ? WHERE id = ?");
                $stmt->execute([$payload['new_contact_number'], $req['customer_id']]);
            }
            if (!empty($payload['new_address'])) {
                $stmt = $pdo->prepare("UPDATE customers SET address = ? WHERE id = ?");
                $stmt->execute([$payload['new_address'], $req['customer_id']]);
            }
            if (!empty($payload['new_username'])) {
                // ensure unique username
                $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
                $stmt->execute([$payload['new_username']]);
                if ($stmt->fetchColumn()) {
                    throw new Exception("Username already exists.");
                }
                $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE customer_id = ? AND role = 'customer'");
                $stmt->execute([$payload['new_username'], $req['customer_id']]);
            }
        }

        $new_status = $action_type === 'approve' ? 'Approved' : 'Rejected';
        $stmt = $pdo->prepare("UPDATE change_requests SET status = ?, reviewed_by = ?, reviewed_at = NOW(), admin_note = ? WHERE id = ?");
        $stmt->execute([$new_status, $admin_id, $admin_note !== '' ? $admin_note : null, $request_id]);

        $pdo->commit();
        echo json_encode(["status" => "success"]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_pending_payments') {
    $stmt = $pdo->query("
    
        SELECT p.id, p.payment_date, p.amount, p.reference_number, p.proof_image, p.payment_method,
               b.bill_number, TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as customer_name
        FROM payments p
        JOIN bills b ON p.bill_id = b.id
        JOIN customers c ON b.customer_id = c.id
        WHERE p.status = 'Pending'
        ORDER BY p.payment_date ASC
    ");
    $payments = $stmt->fetchAll();

    echo json_encode([
        "status" => "success",
        "payments" => $payments
    ]);
    exit;
}

if ($action === 'process_payment') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["status" => "error", "message" => "Invalid request method"]);
        exit;
    }

    $payment_id = $_POST['payment_id'] ?? null;
    $action_type = $_POST['action_type'] ?? null; // 'approve' or 'reject'

    if (!$payment_id || !in_array($action_type, ['approve', 'reject'])) {
        echo json_encode(["status" => "error", "message" => "Invalid parameters"]);
        exit;
    }

    try {
        $pdo->beginTransaction();

        $status = $action_type === 'approve' ? 'Approved' : 'Rejected';
        
        $stmt = $pdo->prepare("SELECT bill_id, reference_number, payment_method FROM payments WHERE id = ? AND status = 'Pending'");
        $stmt->execute([$payment_id]);
        $pay_data = $stmt->fetch();
        
        if (!$pay_data) {
            $pdo->rollBack();
            echo json_encode(["status" => "error", "message" => "Payment not found or already processed."]);
            exit;
        }

        // Resiliency check for processed_by
        $payment_cols = $pdo->query("DESCRIBE payments")->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('processed_by', $payment_cols)) {
            $stmt = $pdo->prepare("UPDATE payments SET status = ?, processed_by = ? WHERE id = ?");
            $stmt->execute([$status, $admin_id, $payment_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE payments SET status = ? WHERE id = ?");
            $stmt->execute([$status, $payment_id]);
        }

        if ($action_type === 'approve') {
            $stmt = $pdo->prepare("SELECT bill_id, amount, reference_number FROM payments WHERE id = ?");
            $stmt->execute([$payment_id]);
            $pay_info = $stmt->fetch();

            // Update bill amount_paid and status
            $stmt = $pdo->prepare("UPDATE bills SET amount_paid = amount_paid + ? WHERE id = ?");
            $stmt->execute([$pay_info['amount'], $pay_info['bill_id']]);

            $stmt = $pdo->prepare("SELECT total_amount, amount_paid, bill_number, customer_id FROM bills WHERE id = ?");
            $stmt->execute([$pay_info['bill_id']]);
            $bill = $stmt->fetch();

            $new_status = ($bill['amount_paid'] >= $bill['total_amount']) ? 'Paid' : ($bill['amount_paid'] > 0 ? 'Partially Paid' : 'Unpaid');
            $stmt = $pdo->prepare("UPDATE bills SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $pay_info['bill_id']]);
        }

        $pdo->commit();

        $action_str = strtoupper($action_type) . '_PAYMENT';
        logActivity($admin_id, $action_str, 'payments', $payment_id, "Admin updated payment $payment_id for Bill {$pay_data['bill_id']} to " . ucfirst($action_type));

        echo json_encode(["status" => "success"]);
    } catch (Exception $e) {
        $pdo->rollBack();
        echo json_encode(["status" => "error", "message" => "Database error"]);
    }
    exit;
}

if ($action === 'get_overview') {
    try {
        $stats = [];
        $stats['users'] = $pdo->query("SELECT COUNT(*) FROM customers WHERE status = 'active'")->fetchColumn();
        $stats['pending'] = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'Pending'")->fetchColumn();
        
        // Total Revenue (Paid bills via Approved payments)
        $revenue = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'Approved'")->fetchColumn();
        $stats['revenue'] = $revenue;
        
        // Total Consumption
        $stats['total_consumption'] = $pdo->query("SELECT COALESCE(SUM(consumption), 0) FROM meter_readings")->fetchColumn();
        
        // Unpaid Bills count
        $stats['unpaid_count'] = $pdo->query("SELECT COUNT(id) FROM bills WHERE status != 'Paid'")->fetchColumn();
        
        // Collection Efficiency: Total Collected / (Total Collected + Remaining Balance)
        $remaining_balance = $pdo->query("SELECT COALESCE(SUM(total_amount - amount_paid), 0) FROM bills WHERE status != 'Paid'")->fetchColumn();
        $expected_total = $revenue + $remaining_balance;
        $stats['efficiency'] = $expected_total > 0 ? round(($revenue / $expected_total) * 100, 2) : 0;
        
        $settings = $pdo->query("SELECT name, value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
        $penalty_rate = (float)($settings['penalty_rate'] ?? 50.00);

        // --- Integrated Staff Data ---
        $meters = $pdo->query("
            SELECT m.id, m.meter_number, TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as name, c.username,
            COALESCE((SELECT current_reading FROM meter_readings WHERE meter_id = m.id ORDER BY reading_date DESC LIMIT 1), 0) as previous_reading
            FROM meters m
            LEFT JOIN customers c ON m.customer_id = c.id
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

        foreach ($pending_bills as &$b) {
            if ($b['has_pending'] > 0) {
                $b['status'] = 'For Verification';
            } elseif (strtotime($b['due_date']) < strtotime(date('Y-m-d'))) {
                $b['status'] = 'Overdue';
                $b['total_amount'] = round((float)$b['total_amount'] + $penalty_rate, 2);
            } else {
                $b['status'] = 'Unpaid';
            }
        }
        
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

        $history = $pdo->query("
            SELECT p.payment_date, TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as customer_name, b.bill_number, p.amount, p.payment_method, p.status
            FROM payments p
            JOIN bills b ON p.bill_id = b.id
            JOIN customers c ON b.customer_id = c.id
            ORDER BY p.payment_date DESC LIMIT 50
        ")->fetchAll();

        // Revenue Trend (Last 12 months)
        $revenue_trend = $pdo->query("
            SELECT DATE_FORMAT(payment_date, '%Y-%m') as month, SUM(amount) as total_revenue
            FROM payments
            WHERE status = 'Approved'
            GROUP BY month
            ORDER BY month DESC LIMIT 12
        ")->fetchAll(PDO::FETCH_ASSOC);

        // Consumption Trend (Last 12 months)
        $consumption_trend = $pdo->query("
            SELECT DATE_FORMAT(reading_date, '%Y-%m') as month, SUM(consumption) as total_consumption
            FROM meter_readings
            GROUP BY month
            ORDER BY month DESC LIMIT 12
        ")->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            "status" => "success", 
            "stats" => $stats, 
            "settings" => $settings,
            "meters" => $meters,
            "pending_bills" => $pending_bills,
            "complaints" => $complaints,
            "recent_readings" => $recent_readings,
            "history" => $history,
            "revenue_trend" => $revenue_trend,
            "consumption_trend" => $consumption_trend
        ]);
    } catch (Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'update_settings') {
    $water_rate = parsePositiveMoney($_POST['water_rate'] ?? 0, 'Water rate');
    $penalty_rate = parsePositiveMoney($_POST['penalty_rate'] ?? 0, 'Penalty rate');
    $gcash_number = trim($_POST['gcash_number'] ?? '');
    $maya_number = trim($_POST['maya_number'] ?? '');
    $bank_transfer_info = trim($_POST['bank_transfer_info'] ?? '');

    try {
        $stmt = $pdo->prepare("INSERT INTO settings (name, value) VALUES (?, ?) ON DUPLICATE KEY UPDATE value = VALUES(value)");
        $stmt->execute(['water_rate', $water_rate]);
        $stmt->execute(['penalty_rate', $penalty_rate]);
        $stmt->execute(['gcash_number', $gcash_number]);
        $stmt->execute(['maya_number', $maya_number]);
        $stmt->execute(['bank_transfer_info', $bank_transfer_info]);
        echo json_encode(["status" => "success"]);
    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'post_announcement') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    if (!empty($title) && !empty($content)) {
        $pdo->prepare("INSERT INTO announcements (title, content, posted_by) VALUES (?, ?, ?)")->execute([$title, $content, $admin_id]);
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error"]);
    }
    exit;
}

if ($action === 'get_users') {
    // Fetch Admin/Staff users from users table
    $stmt1 = $pdo->query("SELECT id, username, role, status, created_at, 'internal' as source, NULL as address, NULL as contact_number, NULL as full_name 
                          FROM users 
                          WHERE status = 'active'");
    $internalUsers = $stmt1->fetchAll();
    
    echo json_encode(["status" => "success", "users" => $internalUsers]);
    exit;
}

if ($action === 'add_user') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $role = $_POST['role'] ?? 'admin';
    
    if (empty($username) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "All fields required."]);
        exit;
    }
    
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)")->execute([$username, $hash, $role]);
        echo json_encode(["status" => "success"]);
    } catch(PDOException $e) {
        if ($e->getCode() == 23000) {
            echo json_encode(["status" => "error", "message" => "Username already exists."]);
        } else {
            echo json_encode(["status" => "error", "message" => "Database error."]);
        }
    }
    exit;
}

if ($action === 'update_user') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["status" => "error", "message" => "Invalid method"]);
        exit;
    }
    $user_id = (int)($_POST['user_id'] ?? 0);
    $username = trim($_POST['username'] ?? '');
    $role = $_POST['role'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!$user_id || !$username || !$role) {
        echo json_encode(["status" => "error", "message" => "Missing required fields."]);
        exit;
    }

    try {
        $pdo->beginTransaction();
        
        // Check if username already exists for other users
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND id != ?");
        $stmt->execute([$username, $user_id]);
        if ($stmt->fetch()) {
            throw new Exception("Username already exists.");
        }

        if ($password !== '') {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET username = ?, role = ?, password_hash = ? WHERE id = ?");
            $stmt->execute([$username, $role, $hash, $user_id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET username = ?, role = ? WHERE id = ?");
            $stmt->execute([$username, $role, $user_id]);
        }
        
        $pdo->commit();
        logActivity($admin_id, 'UPDATED_USER', 'users', $user_id, "Admin updated user account ID $user_id");
        echo json_encode(["status" => "success"]);
    } catch(Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'delete_user') {
    $user_id = $_POST['user_id'] ?? null;
    if ($user_id == $_SESSION['user_id']) {
        echo json_encode(["status" => "error", "message" => "Cannot delete your own account."]);
        exit;
    }
    if ($user_id) {
        try {
            $pdo->prepare("UPDATE users SET status = 'inactive' WHERE id = ?")->execute([$user_id]);
            logActivity($admin_id, 'DELETED_USER', 'users', $user_id, "Admin deactivated user account ID $user_id");
            echo json_encode(["status" => "success"]);
        } catch(Exception $e) {
            echo json_encode(["status" => "error", "message" => "Database error."]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid ID."]);
    }
    exit;
}

if ($action === 'update_bill') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(["status" => "error", "message" => "Invalid method"]); exit; }
    
    $bill_id = $_POST['bill_id'] ?? null;
    $amount = $_POST['amount'] ?? null;
    $arrears = $_POST['arrears'] ?? null;
    $penalty = $_POST['penalty'] ?? null;
    $status = $_POST['status'] ?? null;

    if (!$bill_id) { echo json_encode(["status" => "error", "message" => "Bill ID missing"]); exit; }

    try {
        $pdo->beginTransaction();
        
        $fields = [];
        $params = [];
        if ($amount !== null && $amount !== '') { $fields[] = "amount = ?"; $params[] = $amount; }
        if ($arrears !== null && $arrears !== '') { $fields[] = "arrears = ?"; $params[] = $arrears; }
        if ($penalty !== null && $penalty !== '') { $fields[] = "penalty = ?"; $params[] = $penalty; }
        if ($status !== null && $status !== '') { $fields[] = "status = ?"; $params[] = $status; }
        
        if (empty($fields)) { throw new Exception("No fields to update."); }
        
        $params[] = $bill_id;
        $sql = "UPDATE bills SET " . implode(", ", $fields) . " WHERE id = ?";
        
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        
        $pdo->commit();
        
        logActivity($admin_id, 'UPDATED_INVOICE_OVERRIDE', 'bills', $bill_id, "Admin overridden bill ID $bill_id fields");
        
        echo json_encode(["status" => "success", "message" => "Bill updated successfully."]);
    } catch(Exception $e) { 
        if ($pdo->inTransaction()) $pdo->rollBack(); 
        echo json_encode(["status" => "error", "message" => $e->getMessage()]); 
    }
    exit;
}

if ($action === 'create_manual_invoice') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(["status" => "error", "message" => "Invalid method"]); exit; }
    
    $meter_id = isset($_POST['meter_id']) ? (int)$_POST['meter_id'] : 0;
    $reading_date = $_POST['reading_date'] ?? null;
    $due_date = $_POST['due_date'] ?? null;
    $current_reading = isset($_POST['current_reading']) ? (float)$_POST['current_reading'] : 0;

    if (!$meter_id || !$reading_date || !$due_date) {
        echo json_encode(["status" => "error", "message" => "Missing required fields."]);
        exit;
    }

    if (strtotime($due_date) < strtotime($reading_date)) {
        echo json_encode(["status" => "error", "message" => "Due date cannot be earlier than bill date."]);
        exit;
    }

    try {
        $pdo->beginTransaction();
        
        $customer_id = resolveCustomerIdForMeter($pdo, $meter_id);
        if (!$customer_id) throw new Exception("Meter not found or no active customer assigned.");

        // 1. Fetch Previous Reading Automatically
        $stmt = $pdo->prepare("SELECT current_reading FROM meter_readings WHERE meter_id = ? ORDER BY reading_date DESC, id DESC LIMIT 1");
        $stmt->execute([$meter_id]);
        $previous_reading = (float)$stmt->fetchColumn() ?: 0.0;

        if ($current_reading < $previous_reading) {
            throw new Exception("Current reading ($current_reading) cannot be lower than previous reading ($previous_reading).");
        }

        // 2. Auto Arrears & Penalty Calculation
        $stmt = $pdo->prepare("SELECT SUM(amount + arrears + penalty + other_charges) FROM bills WHERE customer_id = ? AND status != 'Paid'");
        $stmt->execute([$customer_id]);
        $arrears = (float)$stmt->fetchColumn();

        $penalty_rate = getSettingAsFloat($pdo, 'penalty_rate', 50.00);
        // Apply penalty if there are unpaid bills past due date
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM bills WHERE customer_id = ? AND status != 'Paid' AND due_date < ?");
        $stmt->execute([$customer_id, $reading_date]);
        $penalty = ($stmt->fetchColumn() > 0) ? $penalty_rate : 0.0;

        // 3. Sequential Bill Number
        $stmt = $pdo->query("SELECT MAX(id) FROM bills");
        $maxId = $stmt->fetchColumn();
        $bill_number = "INV-" . str_pad(($maxId ? $maxId + 1 : 1), 6, '0', STR_PAD_LEFT);

        $consumption = round($current_reading - $previous_reading, 2);
        $water_rate = getSettingAsFloat($pdo, 'water_rate', 25.00);
        $amount = round($consumption * $water_rate, 2);

        $stmt = $pdo->prepare("INSERT INTO meter_readings (meter_id, reading_date, previous_reading, current_reading, consumption, encoded_by) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$meter_id, $reading_date, $previous_reading, $current_reading, $consumption, $admin_id]);
        $reading_id = $pdo->lastInsertId();

        // Auto-generate billing period description
        $billing_period = date('F Y', strtotime($reading_date));
        $total_amount = round($amount + $arrears + $penalty, 2);

        $stmt = $pdo->prepare("INSERT INTO bills (customer_id, reading_id, billing_period, consumption, water_rate, bill_number, bill_date, due_date, arrears, penalty, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Unpaid')");
        $stmt->execute([$customer_id, $reading_id, $billing_period, $consumption, $water_rate, $bill_number, $reading_date, $due_date, $arrears, $penalty]);
        $new_bill_id = $pdo->lastInsertId();

        $pdo->commit();
        logActivity($admin_id, 'CREATED_MANUAL_INVOICE', 'bills', $new_bill_id, "Generated Manual Invoice $bill_number for Meter $meter_id");
        echo json_encode(["status" => "success", "message" => "Manual Invoice generated successfully."]);
    } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); echo json_encode(["status" => "error", "message" => $e->getMessage()]); }
    exit;
}

if ($action === 'process_walkin') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(["status" => "error", "message" => "Invalid method"]); exit; }
    $bill_id = isset($_POST['bill_id']) ? (int)$_POST['bill_id'] : 0;
    $amount = parsePositiveMoney($_POST['amount'] ?? null, 'amount');
    if (!$bill_id || $amount <= 0) { echo json_encode(["status" => "error", "message" => "Required fields are missing or invalid."]); exit; }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("SELECT id, customer_id, amount, arrears, penalty, due_date, status FROM bills WHERE id = ? FOR UPDATE");
        $stmt->execute([$bill_id]);
        $bill = $stmt->fetch();
        if (!$bill) {
            throw new Exception("Bill not found.");
        }
        if ($bill['status'] === 'Paid') {
            throw new Exception("Bill is already paid.");
        }
        
        $expected_total = (float)$bill['amount'] + (float)$bill['arrears'] + (float)$bill['penalty'] + (float)($bill['other_charges'] ?? 0);
        
        // Update amount_paid
        $stmt = $pdo->prepare("UPDATE bills SET amount_paid = amount_paid + ? WHERE id = ?");
        $stmt->execute([$amount, $bill_id]);

        // Generate Reference Number for Walk-in
        $ref_number = "WALK-" . date('Ymd') . "-" . strtoupper(substr(uniqid(), -4));
        
        // Record transaction (Walk-in History)
        $stmt = $pdo->prepare("SELECT id FROM payments WHERE bill_id = ?");
        $stmt->execute([$bill_id]);
        $existing_pay_id = $stmt->fetchColumn();

        $payment_cols = $pdo->query("DESCRIBE payments")->fetchAll(PDO::FETCH_COLUMN);
        
        if ($existing_pay_id) {
            // Update status and details of existing record to avoid Duplicate Entry error
            if (in_array('processed_by', $payment_cols)) {
                $stmt = $pdo->prepare("UPDATE payments SET amount = ?, payment_method = 'Cash', transaction_type = 'Walk-in', status = 'Approved', processed_by = ?, reference_number = ? WHERE id = ?");
                $stmt->execute([$amount, $admin_id, $ref_number, $existing_pay_id]);
            } else {
                $stmt = $pdo->prepare("UPDATE payments SET amount = ?, payment_method = 'Cash', transaction_type = 'Walk-in', status = 'Approved', reference_number = ? WHERE id = ?");
                $stmt->execute([$amount, $ref_number, $existing_pay_id]);
            }
            $payment_id = $existing_pay_id;
        } else {
            // Insert new record if none exists
            if (in_array('processed_by', $payment_cols)) {
                $stmt = $pdo->prepare("INSERT INTO payments (bill_id, amount, payment_method, transaction_type, status, processed_by, reference_number) VALUES (?, ?, 'Cash', 'Walk-in', 'Approved', ?, ?)");
                $stmt->execute([$bill_id, $amount, $admin_id, $ref_number]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO payments (bill_id, amount, payment_method, transaction_type, status, reference_number) VALUES (?, ?, 'Cash', 'Walk-in', 'Approved', ?)");
                $stmt->execute([$bill_id, $amount, $ref_number]);
            }
            $payment_id = $pdo->lastInsertId();
        }

        // Recalculate status
        $stmt = $pdo->prepare("SELECT total_amount, amount_paid FROM bills WHERE id = ?");
        $stmt->execute([$bill_id]);
        $bill_state = $stmt->fetch();
        $new_status = ($bill_state['amount_paid'] >= $bill_state['total_amount']) ? 'Paid' : ($bill_state['amount_paid'] > 0 ? 'Partially Paid' : 'Unpaid');
        $pdo->prepare("UPDATE bills SET status = ? WHERE id = ?")->execute([$new_status, $bill_id]);
        
        $pdo->commit();
        $action_label = $existing_pay_id ? 'UPDATED_PAYMENT' : 'APPROVED_PAYMENT';
        logActivity($admin_id, $action_label, 'payments', $payment_id, "Admin processed Walk-in Payment for Bill $bill_id Amount $amount");

        echo json_encode(["status" => "success"]);
    } catch(Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); echo json_encode(["status" => "error", "message" => $e->getMessage()]); }
    exit;
}

if ($action === 'update_complaint') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(["status" => "error", "message" => "Invalid method"]); exit; }
    $id = isset($_POST['complaint_id']) ? (int)$_POST['complaint_id'] : 0;
    $status = $_POST['status'] ?? null;
    $response = trim($_POST['response'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    $allowed_statuses = ['Unresolved', 'Processing', 'Resolved'];
    if ($id && $status && in_array($status, $allowed_statuses, true)) {
        try {
            $pdo->beginTransaction();
            
            $stmt = $pdo->prepare("SELECT description FROM complaints WHERE id = ?");
            $stmt->execute([$id]);
            $old_desc = $stmt->fetchColumn();
            
            $final_desc = $description;
            if ($old_desc && preg_match('/\[IMG:.*?\]/', $old_desc, $matches)) {
                if (!str_contains($final_desc, $matches[0])) {
                    $final_desc .= "\n\n" . $matches[0];
                }
            }

            $sql = "UPDATE complaints SET status = ?, response = ?, subject = ?, description = ? WHERE id = ?";
            $pdo->prepare($sql)->execute([$status, $response, $subject, $final_desc, $id]);
            
            $pdo->commit();
            logActivity($admin_id, 'UPDATED_COMPLAINT', 'complaints', $id, "Updated Complaint $id Status to $status with edits");
            echo json_encode(["status" => "success"]);
        } catch (Exception $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    } else {
        echo json_encode(["status" => "error", "message" => "Invalid complaint update request."]);
    }
    exit;
}

if ($action === 'update_reading') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(["status" => "error", "message" => "Invalid method"]); exit; }
    
    $reading_id = isset($_POST['reading_id']) ? (int)$_POST['reading_id'] : 0;
    $new_current_reading = isset($_POST['new_current_reading']) ? (float)$_POST['new_current_reading'] : null;

    if (!$reading_id || $new_current_reading === null || $new_current_reading < 0) { echo json_encode(["status" => "error", "message" => "Missing or invalid fields"]); exit; }

    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("SELECT previous_reading, current_reading FROM meter_readings WHERE id = ?");
        $stmt->execute([$reading_id]);
        $reading = $stmt->fetch();
        if (!$reading) throw new Exception("Reading not found.");
        
        if ($new_current_reading < $reading['previous_reading']) {
            throw new Exception("New reading cannot be strictly lower than previous reading.");
        }
        
        $stmt = $pdo->prepare("SELECT id, status FROM bills WHERE reading_id = ?");
        $stmt->execute([$reading_id]);
        $bill = $stmt->fetch();
        
        if ($bill && $bill['status'] === 'Paid') {
            throw new Exception("Cannot modify reading. The associated bill has already been paid.");
        }
        
        $new_consumption = round($new_current_reading - (float)$reading['previous_reading'], 2);

        $stmt = $pdo->prepare("UPDATE meter_readings SET current_reading = ?, consumption = ? WHERE id = ?");
        $stmt->execute([$new_current_reading, $new_consumption, $reading_id]);
        
        if ($bill) {
            $stmt = $pdo->prepare("UPDATE bills SET consumption = ? WHERE id = ?");
            $stmt->execute([$new_consumption, $bill['id']]);
        }
        
        $pdo->commit();
        logActivity($admin_id, 'UPDATED_READING', 'meter_readings', $reading_id, "Updated Meter Reading ID $reading_id. New Current Reading: $new_current_reading");
        echo json_encode(["status" => "success"]);
    } catch(Exception $e) { 
        if ($pdo->inTransaction()) $pdo->rollBack(); 
        echo json_encode(["status" => "error", "message" => $e->getMessage()]); 
    }
    exit;
}

if ($action === 'create_customer_account') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(["status" => "error", "message" => "Invalid method"]); exit; }
    
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $suffix = trim($_POST['suffix'] ?? '');
    $street = trim($_POST['street'] ?? '');
    $barangay = trim($_POST['barangay'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $account_status = $_POST['account_status'] ?? 'active';
    
    // Default values for Panaon
    $city = "Panaon";
    $province = "Southern Leyte"; // Optional, but usually Panaon is in Southern Leyte
    $house_no = "";
    
    // Construct full address
    $address = trim("$street, $barangay, $city");
    
    if (!$first_name || !$last_name || !$street || !$barangay || !$contact_number || !$username || !$password) {
        echo json_encode(["status" => "error", "message" => "All fields are required."]);
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Check if username exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);
        if ($stmt->fetch()) {
            throw new Exception("Username already exists.");
        }
        
        // Create customer record
        $stmt = $pdo->prepare("INSERT INTO customers (first_name, middle_name, last_name, suffix, house_no, street, barangay, city, province, address, contact_number, username, status, account_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'active', ?)");
        $stmt->execute([$first_name, $middle_name, $last_name, $suffix, $house_no, $street, $barangay, $city, $province, $address, $contact_number, $username, $account_status]);
        $customer_id = $pdo->lastInsertId();
        
        // Create account in unified users table
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (customer_id, username, password_hash, role, is_temp_password) VALUES (?, ?, ?, 'customer', 0)");
        $stmt->execute([$customer_id, $username, $hash]);

        // Assign Meter if provided by number
        $meter_number = trim($_POST['meter_number'] ?? '');
        if ($meter_number !== '') {
            $stmt = $pdo->prepare("SELECT id FROM meters WHERE meter_number = ?");
            $stmt->execute([$meter_number]);
            $meter_id = $stmt->fetchColumn();
            
            if ($meter_id) {
                // Existing meter: Update its owner
                $stmt = $pdo->prepare("UPDATE meters SET customer_id = ?, assigned_date = CURDATE() WHERE id = ?");
                $stmt->execute([$customer_id, $meter_id]);
            } else {
                // New meter: Create it and assign to this customer
                $stmt = $pdo->prepare("INSERT INTO meters (meter_number, customer_id, assigned_date, status) VALUES (?, ?, CURDATE(), 'active')");
                $stmt->execute([$meter_number, $customer_id]);
            }
        }
        
        $pdo->commit();
        logActivity($admin_id, 'CREATED_CUSTOMER_ACCOUNT', 'customers', $customer_id, "Created customer account for $first_name $last_name");
        echo json_encode(["status" => "success", "message" => "Customer account created successfully."]);
    } catch(Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'edit_customer_account') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(["status" => "error", "message" => "Invalid method"]); exit; }
    
    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $first_name = trim($_POST['first_name'] ?? '');
    $middle_name = trim($_POST['middle_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $suffix = trim($_POST['suffix'] ?? '');
    $street = trim($_POST['street'] ?? '');
    $barangay = trim($_POST['barangay'] ?? '');
    $contact_number = trim($_POST['contact_number'] ?? '');
    $account_status = $_POST['account_status'] ?? '';
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Construct full address
    $city = "Panaon";
    $address = trim("$street, $barangay, $city");
    
    if (!$customer_id || !$first_name || !$last_name || !$street || !$barangay || !$contact_number || !$account_status || !$username) {
        echo json_encode(["status" => "error", "message" => "All fields are required."]);
        exit;
    }
    
    try {
        $pdo->beginTransaction();
        
        // Check if username is taken by ANOTHER account
        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? AND (customer_id != ? OR role != 'customer')");
        $stmt->execute([$username, $customer_id]);
        if ($stmt->fetch()) {
            throw new Exception("Username '@$username' is already taken.");
        }

        $stmt = $pdo->prepare("UPDATE customers SET first_name = ?, middle_name = ?, last_name = ?, suffix = ?, street = ?, barangay = ?, city = ?, address = ?, contact_number = ?, account_status = ?, username = ? WHERE id = ?");
        $stmt->execute([$first_name, $middle_name, $last_name, $suffix, $street, $barangay, $city, $address, $contact_number, $account_status, $username, $customer_id]);
        
        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE customer_id = ? AND role = 'customer'");
        $stmt->execute([$username, $customer_id]);
        
        if (!empty($password)) {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ? WHERE customer_id = ? AND role = 'customer'");
            $stmt->execute([$hash, $customer_id]);
        }

        // Handle Meter Assignment change via Meter Number
        $meter_number = trim($_POST['meter_number'] ?? '');
        
        // First, unbind any meter currently assigned to this customer
        $stmt = $pdo->prepare("UPDATE meters SET customer_id = NULL WHERE customer_id = ?");
        $stmt->execute([$customer_id]);
        
        // Then bind the new meter if one is provided and exists
        if ($meter_number !== '') {
            $stmt = $pdo->prepare("SELECT id FROM meters WHERE meter_number = ?");
            $stmt->execute([$meter_number]);
            $meter_id = $stmt->fetchColumn();
            
            if ($meter_id) {
                // Existing meter: Update its owner
                $stmt = $pdo->prepare("UPDATE meters SET customer_id = ?, assigned_date = CURDATE() WHERE id = ?");
                $stmt->execute([$customer_id, $meter_id]);
            } else {
                // New meter: Create it and assign to this customer
                $stmt = $pdo->prepare("INSERT INTO meters (meter_number, customer_id, assigned_date, status) VALUES (?, ?, CURDATE(), 'active')");
                $stmt->execute([$meter_number, $customer_id]);
            }
        }
        
        $pdo->commit();
        logActivity($admin_id, 'EDITED_CUSTOMER_ACCOUNT', 'customers', $customer_id, "Edited customer account for $first_name $last_name");
        echo json_encode(["status" => "success", "message" => "Customer account updated successfully."]);
    } catch(Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'reset_customer_password') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') { echo json_encode(["status" => "error", "message" => "Invalid method"]); exit; }
    
    $customer_id = (int)($_POST['customer_id'] ?? 0);
    $new_password = $_POST['new_password'] ?? '';
    
    if (!$customer_id || !$new_password) {
        echo json_encode(["status" => "error", "message" => "Customer ID and new password are required."]);
        exit;
    }
    
    if (strlen($new_password) < 6) {
        echo json_encode(["status" => "error", "message" => "Password must be at least 6 characters."]);
        exit;
    }
    
    try {
        $hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, is_temp_password = 1 WHERE customer_id = ? AND role = 'customer'");
        $stmt->execute([$hash, $customer_id]);
        
        logActivity($admin_id, 'RESET_CUSTOMER_PASSWORD', 'users', $customer_id, "Reset password for customer ID $customer_id");
        echo json_encode(["status" => "success", "message" => "Password reset successfully."]);
    } catch(Exception $e) {
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'get_transaction_history') {
    $limit = isset($_GET['limit']) ? (int)$_GET['limit'] : 200;
    $type = $_GET['type'] ?? 'All';
    $search = trim($_GET['search'] ?? '');
    $start_date = $_GET['start_date'] ?? '';
    $end_date = $_GET['end_date'] ?? '';

    // Unified query using payments table as source of truth
    $where = " WHERE p.status = 'Approved'";
    $params = [];

    if ($type !== 'All') {
        $where .= " AND p.transaction_type = ?";
        $params[] = $type;
    }

    if ($search !== '') {
        $where .= " AND (TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) LIKE ? OR b.bill_number LIKE ? OR p.reference_number LIKE ?)";
        $search_param = "%$search%";
        $params[] = $search_param;
        $params[] = $search_param;
        $params[] = $search_param;
    }

    if ($start_date !== '') {
        $where .= " AND DATE(p.payment_date) >= ?";
        $params[] = $start_date;
    }

    if ($end_date !== '') {
        $where .= " AND DATE(p.payment_date) <= ?";
        $params[] = $end_date;
    }

    // Main data query
    $query = "
        SELECT 
            p.id, b.customer_id, p.amount as amount_paid, p.transaction_type, p.payment_method, 
            p.payment_date as date_paid, p.reference_number as reference_id, b.bill_number as invoice_number,
            TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as customer_name,
            COALESCE(u.username, 'System') as processed_by_name
        FROM payments p
        JOIN bills b ON p.bill_id = b.id
        LEFT JOIN customers c ON b.customer_id = c.id
        LEFT JOIN users u ON p.processed_by = u.id
        $where
        ORDER BY p.payment_date DESC, p.id DESC LIMIT " . (int)$limit;

    // Summary query
    $summary_sql = "
        SELECT COUNT(*) as total_count, COALESCE(SUM(p.amount), 0) as total_amount
        FROM payments p
        JOIN bills b ON p.bill_id = b.id
        LEFT JOIN customers c ON b.customer_id = c.id
        $where
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $transactions = $stmt->fetchAll();

    $summary_stmt = $pdo->prepare($summary_sql);
    $summary_stmt->execute($params);
    $summary = $summary_stmt->fetch();

    echo json_encode([
        "status" => "success", 
        "transactions" => $transactions,
        "summary" => [
            "count" => (int)$summary['total_count'],
            "total" => (float)$summary['total_amount']
        ]
    ]);
    exit;
}


?>
