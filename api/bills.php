<?php
// api/bills.php
require_once 'utils.php';

requireLogin();

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'list') {
        try {
            if (isAdmin()) {
                // Admin sees all bills
                $stmt = $pdo->query("SELECT bills.*, users.username, users.full_name FROM bills JOIN users ON bills.user_id = users.id ORDER BY created_at DESC");
                $bills = $stmt->fetchAll();
            } else {
                // User sees only their bills
                $stmt = $pdo->prepare("SELECT * FROM bills WHERE user_id = ? ORDER BY created_at DESC");
                $stmt->execute([$_SESSION['user_id']]);
                $bills = $stmt->fetchAll();
            }
            sendResponse(200, $bills, 'Bills fetched successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    } elseif ($action === 'receipt') {
        $billId = $_GET['id'] ?? null;
        if (!$billId) sendResponse(400, null, 'Bill ID is required.');
        try {
            // Get bill and user data including address and meter number
            $stmt = $pdo->prepare("SELECT b.*, u.full_name, u.contact_info, u.username, u.address, m.meter_number FROM bills b JOIN users u ON b.user_id = u.id LEFT JOIN meters m ON m.user_id = u.id WHERE b.id = ?");
            $stmt->execute([$billId]);
            $bill = $stmt->fetch();
            
            if (!$bill) sendResponse(404, null, 'Bill not found.');
            
            // Only admin or owner can view receipt
            if (!isAdmin() && $bill['user_id'] !== $_SESSION['user_id']) {
                sendResponse(403, null, 'Unauthorized to view this receipt.');
            }
            
            // In a full application, this might generate a PDF, but here we return data to be formatted by the frontend
            sendResponse(200, $bill, 'Receipt data fetched successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput();

    if ($action === 'add') {
        requireAdmin();
        
        $userId = $input['user_id'] ?? null;
        $billingMonth = trim($input['billing_month'] ?? '');
        $amount = $input['amount'] ?? null;
        $dueDate = $input['due_date'] ?? '';
        
        // Detailed invoice fields
        $periodStart = $input['period_start'] ?? null;
        $periodEnd = $input['period_end'] ?? null;
        $prevReading = $input['previous_reading'] ?? 0;
        $currReading = $input['current_reading'] ?? 0;
        $consumption = $input['consumption'] ?? 0;
        $arrears = $input['arrears'] ?? 0;
        $penalty = $input['penalty'] ?? 0;
        $disconnDate = $input['disconnection_date'] ?? null;

        if (!$userId || !$billingMonth || !$amount || !$dueDate) {
            sendResponse(400, null, 'User ID, billing month, amount, and due date are required.');
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO bills (user_id, billing_month, amount, due_date, period_start, period_end, previous_reading, current_reading, consumption, arrears, penalty, disconnection_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$userId, $billingMonth, $amount, $dueDate, $periodStart, $periodEnd, $prevReading, $currReading, $consumption, $arrears, $penalty, $disconnDate]);
            sendResponse(201, null, 'Bill created successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    } elseif ($action === 'generate_all') {
        requireAdmin();
        $billingMonth = trim($input['billing_month'] ?? '');
        $amount = $input['amount'] ?? null;
        $dueDate = $input['due_date'] ?? '';

        if (!$billingMonth || !$amount || !$dueDate) {
            sendResponse(400, null, 'Billing month, default amount, and due date are required.');
        }

        try {
            $pdo->beginTransaction();
            // Get all normal users that don't already have a bill for this month
            $stmt = $pdo->prepare("
                SELECT id FROM users 
                WHERE role = 'user' 
                AND id NOT IN (SELECT user_id FROM bills WHERE billing_month = ?)
            ");
            $stmt->execute([$billingMonth]);
            $users = $stmt->fetchAll(PDO::FETCH_COLUMN);

            if (empty($users)) {
                $pdo->rollBack();
                sendResponse(200, null, 'All users already have bills for this month.');
                exit;
            }

            $insertStmt = $pdo->prepare("INSERT INTO bills (user_id, billing_month, amount, due_date) VALUES (?, ?, ?, ?)");
            $count = 0;
            foreach ($users as $userId) {
                $insertStmt->execute([$userId, $billingMonth, $amount, $dueDate]);
                $count++;
            }
            $pdo->commit();
            sendResponse(201, ['count' => $count], "$count bills generated successfully.");
        } catch (PDOException $e) {
            $pdo->rollBack();
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = getJsonInput();
    
    if ($action === 'update') {
        requireAdmin();
        
        $billId = $input['id'] ?? null;
        $amount = $input['amount'] ?? null;
        $dueDate = $input['due_date'] ?? '';
        $status = $input['status'] ?? 'pending';
        
        // Detailed invoice fields
        $periodStart = $input['period_start'] ?? null;
        $periodEnd = $input['period_end'] ?? null;
        $prevReading = $input['previous_reading'] ?? 0;
        $currReading = $input['current_reading'] ?? 0;
        $consumption = $input['consumption'] ?? 0;
        $arrears = $input['arrears'] ?? 0;
        $penalty = $input['penalty'] ?? 0;
        $disconnDate = $input['disconnection_date'] ?? null;
        
        if (!$billId || !$amount || !$dueDate) {
            sendResponse(400, null, 'Bill ID, amount, and due date are required.');
        }

        try {
            $stmt = $pdo->prepare("UPDATE bills SET amount = ?, due_date = ?, status = ?, period_start = ?, period_end = ?, previous_reading = ?, current_reading = ?, consumption = ?, arrears = ?, penalty = ?, disconnection_date = ? WHERE id = ?");
            $stmt->execute([$amount, $dueDate, $status, $periodStart, $periodEnd, $prevReading, $currReading, $consumption, $arrears, $penalty, $disconnDate, $billId]);
            sendResponse(200, null, 'Bill updated successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if ($action === 'delete') {
        requireAdmin();
        $billId = $_GET['id'] ?? null;

        if (!$billId) {
            sendResponse(400, null, 'Bill ID is required.');
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM bills WHERE id = ?");
            $stmt->execute([$billId]);
            sendResponse(200, null, 'Bill deleted successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
}

sendResponse(404, null, 'Endpoint or action not found.');
?>
