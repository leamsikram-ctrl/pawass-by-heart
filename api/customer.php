<?php
// api/customer.php
require_once 'database.php';
initSecureSession();

header('Content-Type: application/json');
error_reporting(E_ALL);
ini_set('display_errors', '0');

if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'customer' || !isset($_SESSION['customer_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$action = $_GET['action'] ?? '';
$customer_id = (int)$_SESSION['customer_id'];
$account_id = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 0;
$pdo = getDB();

function jsonError($message) {
    echo json_encode(["status" => "error", "message" => $message]);
    exit;
}

function requirePostMethod() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        jsonError("Invalid method");
    }
}

function getSettingAsFloat(PDO $pdo, $name, $fallback) {
    $stmt = $pdo->prepare("SELECT value FROM settings WHERE name = ? LIMIT 1");
    $stmt->execute([$name]);
    $value = $stmt->fetchColumn();
    return $value !== false ? (float)$value : (float)$fallback;
}

function parsePositiveMoney($value, $field_name) {
    if (!is_numeric($value)) {
        jsonError("Invalid value for $field_name.");
    }
    $amount = round((float)$value, 2);
    if ($amount < 0) {
        jsonError("$field_name cannot be negative.");
    }
    return $amount;
}


$_SESSION['last_activity'] = time();

if ($action === 'get_data') {
    try {
        $penalty_rate = getSettingAsFloat($pdo, 'penalty_rate', 50.00);
        $water_rate = getSettingAsFloat($pdo, 'water_rate', 15.00);

        // Fetch bank settings
        $stmt_settings = $pdo->query("SELECT name, value FROM settings WHERE name IN ('gcash_number', 'maya_number', 'bank_transfer_info')");
        $bank_settings = $stmt_settings->fetchAll(PDO::FETCH_KEY_PAIR);
        $gcash_number = $bank_settings['gcash_number'] ?? '';
        $maya_number = $bank_settings['maya_number'] ?? '';
        $bank_transfer_info = $bank_settings['bank_transfer_info'] ?? '';

        // Detect column availability for resilient queries
        $bill_cols = $pdo->query("DESCRIBE bills")->fetchAll(PDO::FETCH_COLUMN);
        $has_bill_user_id = in_array('user_id', $bill_cols);
        
        $pay_cols = $pdo->query("DESCRIBE payments")->fetchAll(PDO::FETCH_COLUMN);
        $has_pay_user_id = in_array('user_id', $pay_cols);

        // Detect if other_charges exists in bills
        $has_other_charges = in_array('other_charges', $bill_cols);
        $other_charges_field = $has_other_charges ? "COALESCE(b.other_charges, 0)" : "0.00";

        $bill_where = $has_bill_user_id 
            ? "(b.customer_id = ? OR ((b.customer_id IS NULL OR b.customer_id = 0) AND b.user_id = ?))" 
            : "b.customer_id = ?";
        $bill_params = $has_bill_user_id ? [$customer_id, $customer_id] : [$customer_id];

        $stmt = $pdo->prepare("
            SELECT b.id, b.bill_number, b.bill_date, b.due_date, b.amount, b.arrears, b.penalty, b.billing_period,
                   $other_charges_field as other_charges, COALESCE(b.amount_paid, 0) as amount_paid, b.status,
                   mr.previous_reading, mr.current_reading, mr.consumption,
                   ROUND((COALESCE(b.amount, 0) + COALESCE(b.arrears, 0) + COALESCE(b.penalty, 0) + $other_charges_field) - COALESCE(b.amount_paid, 0), 2) AS balance_due,
                   COALESCE(b.total_amount, ROUND((COALESCE(b.amount, 0) + COALESCE(b.arrears, 0) + COALESCE(b.penalty, 0) + $other_charges_field), 2), 0) AS total_amount,
                   (SELECT COUNT(id) FROM payments p WHERE p.bill_id = b.id AND p.status = 'Pending') AS has_pending_payment
            FROM bills b
            LEFT JOIN meter_readings mr ON b.reading_id = mr.id
            WHERE $bill_where
            ORDER BY b.bill_date DESC, b.id DESC
        ");
        $stmt->execute($bill_params);
        $bills = $stmt->fetchAll();

        $balance = 0.0;
        $today = date('Y-m-d');
        $due_date_alerts = [];

        foreach ($bills as &$bill) {
            // Apply Live Penalty logic if overdue and not paid/pending
            $is_overdue = strtotime($bill['due_date']) < strtotime($today);
            if ($is_overdue && $bill['status'] === 'Unpaid' && (int)$bill['has_pending_payment'] === 0) {
                $bill['penalty'] = (float)$bill['penalty'] + $penalty_rate;
                $bill['total_amount'] = (float)$bill['total_amount'] + $penalty_rate;
                $bill['balance_due'] = (float)$bill['balance_due'] + $penalty_rate;
                $bill['status'] = 'Overdue';
            }

            if ((int)$bill['has_pending_payment'] > 0) {
                $bill['status'] = 'For Verification';
            } elseif ($bill['status'] === 'Unpaid' && $is_overdue) {
                $bill['status'] = 'Overdue';
            }

            // Calculate balance: exclude Paid and For Verification
            if ($bill['status'] !== 'Paid' && $bill['status'] !== 'For Verification') {
                $balance += (float)$bill['balance_due'];
                
                // Add to Alerts System
                $due_time = strtotime($bill['due_date']);
                $today_time = strtotime($today);
                $diff_days = round(($due_time - $today_time) / (60 * 60 * 24));
                
                if ($diff_days < 0) {
                    $due_date_alerts[] = [
                        "type" => "danger",
                        "level" => "Final Notice",
                        "message" => "Your water service bill for the current billing cycle is currently overdue since " . $bill['due_date'] . ". Please settle your balance immediately to ensure uninterrupted service.",
                        "bill_id" => $bill['id'],
                        "days" => abs($diff_days),
                        "is_system" => true
                    ];
                } elseif ($diff_days == 0) {
                    $due_date_alerts[] = [
                        "type" => "warning",
                        "level" => "Payment Reminder",
                        "message" => "Please be advised that your water service bill for this month is due for payment today. We appreciate your prompt attention to this matter.",
                        "bill_id" => $bill['id'],
                        "days" => 0,
                        "is_system" => true
                    ];
                } elseif ($diff_days <= 3) {
                    $due_date_alerts[] = [
                        "type" => "info",
                        "level" => "Service Notice",
                        "message" => "This is a courtesy reminder that your water service bill for the current period is scheduled for payment on " . $bill['due_date'] . ". Please ensure payment is processed by this date.",
                        "bill_id" => $bill['id'],
                        "days" => $diff_days,
                        "is_system" => true
                    ];
                }
            }
        }
        unset($bill);
        $balance = round($balance, 2);

        // Fetch Last Reading from ANY reading assigned to this customer's meters
        $stmt = $pdo->prepare("
            SELECT mr.current_reading
            FROM meter_readings mr
            JOIN meters m ON mr.meter_id = m.id
            WHERE m.customer_id = ?
            ORDER BY mr.reading_date DESC, mr.id DESC
            LIMIT 1
        ");
        $stmt->execute([$customer_id]);
        $last_reading = $stmt->fetchColumn();
        if ($last_reading === false) {
            $last_reading = 0;
        }
        
        // Fetch Payment History / Transaction History for the Customer
        $pay_cols_desc = $pdo->query("DESCRIBE payments")->fetchAll(PDO::FETCH_COLUMN);
        $has_ref_num = in_array('reference_number', $pay_cols_desc);
        $has_txn_ref = in_array('transaction_ref', $pay_cols_desc);

        $ref_field = "NULL"; 
        if ($has_ref_num && $has_txn_ref) $ref_field = "COALESCE(p.reference_number, p.transaction_ref)";
        else if ($has_ref_num) $ref_field = "p.reference_number";
        else if ($has_txn_ref) $ref_field = "p.transaction_ref";

        $pay_where = "b.customer_id = ?";
        $pay_params = [$customer_id];

        $stmt_pay = $pdo->prepare("
            SELECT 
                p.id, 
                p.amount AS amount_paid, 
                p.payment_method, 
                p.payment_date, 
                p.status, 
                $ref_field AS reference_number,
                b.bill_number, 
                b.bill_date,
                b.due_date,
                COALESCE(NULLIF(CAST(b.total_amount AS DECIMAL(10,2)), 0), ROUND((COALESCE(b.amount, 0) + COALESCE(b.arrears, 0) + COALESCE(b.penalty, 0) + $other_charges_field), 2), 0) AS amount_due,
                ROUND(
                    (COALESCE(NULLIF(CAST(b.total_amount AS DECIMAL(10,2)), 0), ROUND((COALESCE(b.amount, 0) + COALESCE(b.arrears, 0) + COALESCE(b.penalty, 0) + COALESCE(b.other_charges, 0)), 2), 0)) - COALESCE(b.amount_paid, 0)
                , 2) AS remaining_balance
            FROM payments p
            LEFT JOIN bills b ON p.bill_id = b.id
            WHERE $pay_where
            ORDER BY p.payment_date DESC, p.id DESC
        ");
        $stmt_pay->execute($pay_params);
        $payments_history = $stmt_pay->fetchAll();

        // Calculate Summary Statistics
        $total_paid_sum = 0.0;
        foreach($payments_history as $ph) {
            if ($ph['status'] === 'Approved' || $ph['status'] === 'paid' || $ph['status'] === 'Success') {
                $total_paid_sum += (float)$ph['amount_paid'];
            }
        }

        $summary_stats = [
            "total_bills" => count($bills),
            "total_paid" => round($total_paid_sum, 2),
            "total_balance" => $balance,
            "total_transactions" => count($payments_history)
        ];

        // Fetch Complaints
        $complaints = [];
        try {
            $comp_cols = $pdo->query("DESCRIBE complaints")->fetchAll(PDO::FETCH_COLUMN);
            $f_col = in_array('customer_id', $comp_cols) ? 'customer_id' : 'user_id';
            $stmt = $pdo->prepare("SELECT id, subject, description, status, response, created_at FROM complaints WHERE $f_col = ? ORDER BY created_at DESC");
            $stmt->execute([$customer_id]);
            $complaints = $stmt->fetchAll();
        } catch (Throwable $e) { /* Table might be missing */ }

        // Global fetch: Announcements are for everyone
        $stmt_ann = $pdo->query("SELECT id, title, content, created_at FROM announcements ORDER BY created_at DESC");
        $announcements = $stmt_ann ? $stmt_ann->fetchAll() : [];


        $stmt = $pdo->prepare("
            SELECT 
                TRIM(CONCAT_WS(' ', c.first_name, c.middle_name, c.last_name, c.suffix)) as name,
                c.first_name, c.middle_name, c.last_name, c.suffix,
                COALESCE(
                    NULLIF(CONCAT_WS(', ', NULLIF(CONCAT_WS(' ', c.house_no, c.street), ''), NULLIF(c.barangay, ''), NULLIF(c.city, ''), NULLIF(c.province, '')), ''),
                    c.address
                ) as address,
                c.house_no, c.street, c.barangay, c.city, c.province,
                c.contact_number, 
                c.status, 
                c.profile_picture, 
                u.username, u.is_temp_password,
                c.account_status, 'customer' as account_type
            FROM customers c
            LEFT JOIN users u ON u.customer_id = c.id AND u.role = 'customer'
            WHERE c.id = ?
            LIMIT 1
        ");
        $stmt->execute([$customer_id]);
        $profile = $stmt->fetch();
        if (!$profile) {
            throw new Exception("Customer profile not found.");
        }

        $stmt = $pdo->prepare("
            SELECT meter_number
            FROM meters
            WHERE customer_id = ?
            ORDER BY meter_number ASC
        ");
        $stmt->execute([$customer_id]);
        $meters = array_column($stmt->fetchAll(), 'meter_number');
        $profile['meters'] = $meters;

        echo json_encode([
            "status" => "success",
            "balance" => $balance,
            "last_reading" => $last_reading,
            "bills" => $bills,
            "payments_history" => $payments_history,
            "summary_stats" => $summary_stats,
            "complaints" => $complaints,
            "announcements" => $announcements,
            "due_date_alerts" => $due_date_alerts,
            "profile" => $profile,
            "rates" => [
                "water_rate" => $water_rate,
                "penalty_rate" => $penalty_rate
            ],
            "bank_accounts" => [
                "GCash" => $gcash_number,
                "Maya" => $maya_number,
                "Bank Transfer" => $bank_transfer_info
            ]
        ]);
    } catch (Throwable $e) {
        jsonError($e->getMessage());
    }
    exit;
}

if ($action === 'update_pfp') {
    requirePostMethod();
    try {
        if (!isset($_FILES['profile_picture']) || $_FILES['profile_picture']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception("No image file uploaded.");
        }

        $upload_dir = __DIR__ . '/../assets/uploads/profiles';
        $filename = saveUploadedImage('profile_picture', $upload_dir, 'pfp');

        if ($filename) {
            // Get old pfp to delete it
            $stmt = $pdo->prepare("SELECT profile_picture FROM customers WHERE id = ?");
            $stmt->execute([$customer_id]);
            $old_pfp = $stmt->fetchColumn();

            $stmt = $pdo->prepare("UPDATE customers SET profile_picture = ? WHERE id = ?");
            $stmt->execute([$filename, $customer_id]);

            if ($old_pfp && file_exists($upload_dir . '/' . $old_pfp)) {
                @unlink($upload_dir . '/' . $old_pfp);
            }

            echo json_encode(["status" => "success", "message" => "Profile picture updated.", "filename" => $filename]);
        } else {
            throw new Exception("Failed to process image.");
        }
    } catch (Exception $e) {
        jsonError($e->getMessage());
    }
    exit;
}

if ($action === 'edit_complaint') {
    requirePostMethod();
    $id = isset($_POST['complaint_id']) ? (int)$_POST['complaint_id'] : 0;
    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (!$id || !$subject || !$description) {
        jsonError("Required fields missing.");
    }

    try {
        $stmt = $pdo->prepare("SELECT status, description FROM complaints WHERE id = ? AND customer_id = ?");
        $stmt->execute([$id, $customer_id]);
        $comp = $stmt->fetch();
        if (!$comp) throw new Exception("Complaint not found.");
        if ($comp['status'] !== 'Unresolved') throw new Exception("Only unresolved complaints can be edited.");

        $final_description = $description;
        
        // Handle new image upload
        if (isset($_FILES['proof_image']) && $_FILES['proof_image']['error'] === UPLOAD_ERR_OK) {
            $proof_filename = saveUploadedImage('proof_image', dirname(__DIR__) . '/assets/uploads/complaints', 'comp');
            if ($proof_filename) {
                $final_description .= "\n\n[IMG:" . $proof_filename . "]";
            }
        } else {
            // If no new image, preserve the old one if it existed and was part of the original description 
            // Actually, usually users expect the old image to stay unless they explicitly replace it.
            // But the frontend 'description' might already be stripped of the [IMG:...] tag when loaded into the form.
            // So I should check if the original description had an [IMG:...] and if the new one doesn't, re-add the old one.
            if (preg_match('/\[IMG:(.*?)\]/', $comp['description'], $matches)) {
                if (!preg_match('/\[IMG:(.*?)\]/', $final_description)) {
                    $final_description .= "\n\n" . $matches[0];
                }
            }
        }

        $stmt = $pdo->prepare("UPDATE complaints SET subject = ?, description = ? WHERE id = ? AND customer_id = ?");
        $stmt->execute([$subject, $final_description, $id, $customer_id]);
        echo json_encode(["status" => "success"]);
    } catch (Exception $e) {
        jsonError($e->getMessage());
    }
    exit;
}

if ($action === 'upload_payment') {
    requirePostMethod();

    $bill_id = isset($_POST['bill_id']) ? (int)$_POST['bill_id'] : 0;
    $amount = parsePositiveMoney($_POST['amount'] ?? 0, 'amount');
    $reference_number = trim($_POST['reference_number'] ?? '');
    $payment_method = trim($_POST['payment_method'] ?? 'GCash');
    
    if (!$bill_id || $amount <= 0 || $reference_number === '') {
        jsonError("Required fields are missing or invalid.");
    }

    if (!preg_match('/^[A-Za-z0-9-]{6,30}$/', $reference_number)) {
        jsonError("Invalid reference number format. Use 6-30 alphanumeric characters.");
    }

    try {
        $pdo->beginTransaction();

        $stmt = $pdo->prepare("SELECT id, amount, arrears, penalty, due_date, status FROM bills WHERE id = ? AND customer_id = ? FOR UPDATE");
        $stmt->execute([$bill_id, $customer_id]);
        $bill = $stmt->fetch();
        if (!$bill) {
            throw new Exception("Bill not found.");
        }
        if ($bill['status'] === 'Paid') {
            throw new Exception("This bill is already paid.");
        }

        $stmt = $pdo->prepare("SELECT id, status FROM payments WHERE bill_id = ? LIMIT 1");
        $stmt->execute([$bill_id]);
        $existing_payment = $stmt->fetch();
        if ($existing_payment && $existing_payment['status'] === 'Pending') {
            throw new Exception("A payment for this bill is already pending verification.");
        }
        if ($existing_payment && $existing_payment['status'] === 'Approved') {
            throw new Exception("This bill is already paid.");
        }
        if ($existing_payment && $existing_payment['status'] === 'Rejected') {
            throw new Exception("A rejected payment already exists for this bill. Please contact staff.");
        }

        $penalty_rate = getSettingAsFloat($pdo, 'penalty_rate', 50.00);
        $expected_total = (float)$bill['amount'] + (float)$bill['arrears'] + (float)$bill['penalty'] + (float)($bill['other_charges'] ?? 0);
        if (strtotime($bill['due_date']) < strtotime(date('Y-m-d'))) {
            $expected_total += $penalty_rate;
        }
        $expected_total = round($expected_total, 2);
        if (abs($expected_total - $amount) > 0.01) {
            throw new Exception("Payment amount mismatch. Expected " . number_format($expected_total, 2) . ".");
        }

        $proof_filename = saveUploadedImage('proof_image', dirname(__DIR__) . '/assets/uploads', 'proof');
        if (!$proof_filename) {
            throw new Exception("Proof image is required.");
        }

        $stmt = $pdo->prepare("
            INSERT INTO payments (bill_id, amount, payment_method, reference_number, proof_image, status)
            VALUES (?, ?, ?, ?, ?, 'Pending')
        ");
        $stmt->execute([$bill_id, $amount, $payment_method, $reference_number, $proof_filename]);
        $payment_id = $pdo->lastInsertId();

        $pdo->commit();
        echo json_encode(["status" => "success"]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'submit_complaint') {
    requirePostMethod();

    $subject = trim($_POST['subject'] ?? '');
    $description = trim($_POST['description'] ?? '');
    if ($subject === '' || $description === '') {
        jsonError("Subject and description are required.");
    }

    try {
        $proof_filename = saveUploadedImage('proof_image', dirname(__DIR__) . '/assets/uploads/complaints', 'comp');
        if ($proof_filename) {
            $description .= "\n\n[IMG:" . $proof_filename . "]";
        }

        $stmt = $pdo->prepare("INSERT INTO complaints (customer_id, subject, description, status) VALUES (?, ?, ?, 'Unresolved')");
        $stmt->execute([$customer_id, $subject, $description]);
        $complaint_id = $pdo->lastInsertId();
        echo json_encode(["status" => "success"]);
    } catch (Throwable $e) {
        echo json_encode(["status" => "error", "message" => "Unable to submit complaint."]);
    }
    exit;
}

if ($action === 'update_profile') {
    requirePostMethod();

    $contact_number = trim($_POST['contact_number'] ?? '');
    $password = $_POST['password'] ?? '';
    $repassword = $_POST['repassword'] ?? '';

    if ($contact_number !== '' && !preg_match('/^[0-9+ -]{7,20}$/', $contact_number)) {
        jsonError("Invalid contact number.");
    }

    if ($password !== '' || $repassword !== '') {
        if ($password !== $repassword) {
            jsonError("Passwords do not match.");
        }
        if (strlen($password) < 6) {
            jsonError("Password must be at least 6 characters.");
        }
    }

    try {
        $pdo->beginTransaction();

        if ($contact_number !== '') {
            $stmt = $pdo->prepare("UPDATE customers SET contact_number = ? WHERE id = ?");
            $stmt->execute([$contact_number, $customer_id]);
        }

        if ($password !== '') {
            $new_hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, is_temp_password = 0 WHERE customer_id = ? AND role = 'customer'");
            $stmt->execute([$new_hash, $customer_id]);
        }

        $pdo->commit();
        echo json_encode(["status" => "success"]);
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(["status" => "error", "message" => $e->getMessage()]);
    }
    exit;
}

if ($action === 'request_change_info') {
    requirePostMethod();

    $new_username = trim($_POST['new_username'] ?? '');
    $new_contact_number = trim($_POST['new_contact_number'] ?? '');
    $new_address = trim($_POST['new_address'] ?? '');
    $reason = trim($_POST['reason'] ?? '');

    if ($new_username === '' && $new_contact_number === '' && $new_address === '') {
        jsonError("Please fill in at least one field to request a change.");
    }

    if ($new_username !== '' && !preg_match('/^[A-Za-z0-9._-]{3,30}$/', $new_username)) {
        jsonError("Username must be 3-30 characters and contain only letters, numbers, dot, underscore, or hyphen.");
    }
    if ($new_contact_number !== '' && !preg_match('/^[0-9+ -]{7,20}$/', $new_contact_number)) {
        jsonError("Invalid contact number.");
    }
    if ($new_address !== '' && mb_strlen($new_address) > 255) {
        jsonError("Address is too long.");
    }

    $payload = [
        "new_username" => $new_username !== '' ? $new_username : null,
        "new_contact_number" => $new_contact_number !== '' ? $new_contact_number : null,
        "new_address" => $new_address !== '' ? $new_address : null
    ];

    try {
        $stmt = $pdo->prepare("
            INSERT INTO change_requests (customer_id, request_type, payload_json, reason, status)
            VALUES (?, 'profile_change', ?, ?, 'Pending')
        ");
        $stmt->execute([$customer_id, json_encode($payload), $reason !== '' ? $reason : null]);
        echo json_encode(["status" => "success"]);
    } catch (Throwable $e) {
        error_log("customer.php request_change_info error: " . $e->getMessage());
        echo json_encode(["status" => "error", "message" => "Unable to submit request."]);
    }
    exit;
}

if ($action === 'change_password') {
    requirePostMethod();

    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($account_id <= 0) {
        jsonError("Account record not found.");
    }
    if ($current_password === '' || $new_password === '' || $confirm_password === '') {
        jsonError("All fields are required.");
    }
    if ($new_password !== $confirm_password) {
        jsonError("New passwords do not match.");
    }
    if (strlen($new_password) < 6) {
        jsonError("Password must be at least 6 characters.");
    }

    try {
        $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE customer_id = ? AND role = 'customer' LIMIT 1");
        $stmt->execute([$customer_id]);
        $hash = $stmt->fetchColumn();
        if (!$hash || !password_verify($current_password, $hash)) {
            jsonError("Current password is incorrect.");
        }

        $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password_hash = ?, is_temp_password = 0 WHERE customer_id = ? AND role = 'customer'");
        $stmt->execute([$new_hash, $customer_id]);

        echo json_encode(["status" => "success"]);
    } catch (Throwable $e) {
        error_log("customer.php change_password error: " . $e->getMessage());
        echo json_encode(["status" => "error", "message" => "Unable to change password."]);
    }
    exit;
}

echo json_encode(["status" => "error", "message" => "Invalid action"]);
?>
