<?php
// api/payments.php
require_once 'utils.php';

requireLogin();

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'list') {
        try {
            if (isAdmin()) {
                $stmt = $pdo->query("SELECT p.*, u.username, b.billing_period FROM payments p JOIN bills b ON p.bill_id = b.id JOIN users u ON b.customer_id = u.customer_id AND u.role = 'customer' ORDER BY p.payment_date DESC");
                $payments = $stmt->fetchAll();
            } else {
                $stmt = $pdo->prepare("SELECT p.*, b.billing_period FROM payments p JOIN bills b ON p.bill_id = b.id WHERE b.customer_id = ? ORDER BY p.payment_date DESC");
                $stmt->execute([$_SESSION['customer_id']]);
                $payments = $stmt->fetchAll();
            }
            sendResponse(200, $payments, 'Payments fetched successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput();
    if ($action === 'add') {
        $billId = $input['bill_id'] ?? null;
        $amount = $input['amount'] ?? null;
        $method = trim($input['method'] ?? 'online');
        $transactionRef = trim($input['transaction_ref'] ?? null);

        if (!$billId || !$amount) {
            sendResponse(400, null, 'Bill ID and amount are required.');
        }

        try {
            // Validate bill belongs to user or admin
            $stmt = $pdo->prepare("SELECT * FROM bills WHERE id = ?");
            $stmt->execute([$billId]);
            $bill = $stmt->fetch();
            if (!$bill) {
                sendResponse(404, null, 'Bill not found.');
            }
            if (!isAdmin() && $bill['user_id'] != $_SESSION['user_id']) {
                sendResponse(403, null, 'Unauthorized to pay this bill.');
            }

            if ($bill['status'] === 'paid') {
                sendResponse(400, null, 'Bill is already marked as paid.');
            }

            $pdo->beginTransaction();

            // Mark bill as paid
            $stmt = $pdo->prepare("UPDATE bills SET status = 'paid', paid_at = NOW() WHERE id = ?");
            $stmt->execute([$billId]);

            // Create payment record
            $stmt = $pdo->prepare("INSERT INTO payments (bill_id, amount, payment_method, transaction_ref) VALUES (?, ?, ?, ?)");
            $stmt->execute([
                $billId,
                $amount,
                $method,
                $transactionRef
            ]);

            $pdo->commit();
            sendResponse(201, null, 'Payment recorded successfully.');
        } catch (PDOException $e) {
            $pdo->rollBack();
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
}

sendResponse(404, null, 'Endpoint or action not found.');
?>
