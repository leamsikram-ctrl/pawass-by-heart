<?php
// api/database.php
require_once __DIR__ . '/../config/db.php';


function initSecureSession() {
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'domain' => '',
        'secure' => $is_https,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);

    session_start();
}

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
            
            // Self-healing: Ensure schema is always consistent across all modules
            ensureSchemaConsistency($pdo);
        } catch (PDOException $e) {
            // For production, log error instead of displaying it
            header('HTTP/1.1 500 Internal Server Error');
            echo json_encode(["status" => "error", "message" => "Database connection failed"]);
            exit;
        }
    }
    return $pdo;
}

/**
 * Automatically fixes common schema inconsistencies to prevent system crashes
 */
function ensureSchemaConsistency(PDO $pdo) {
    $table_cols = [
        'bills' => [
            'amount_paid' => "DECIMAL(10,2) DEFAULT 0.00", 
            'other_charges' => "DECIMAL(10,2) DEFAULT 0.00",
            'customer_id' => "INT(11) NULL", 
            'reading_id' => "INT(11) NULL", 
            'bill_number' => "VARCHAR(20) NULL", 
            'bill_date' => "DATE NULL", 
            'billing_period' => "VARCHAR(50) NULL",
            'consumption' => "DECIMAL(10,2) DEFAULT 0.00",
            'water_rate' => "DECIMAL(10,2) DEFAULT 0.00",
            'due_date' => "DATE NULL"
        ],
        'payments' => [
            'bill_id' => "INT(11) NULL",
            'transaction_type' => "VARCHAR(50) DEFAULT 'Online'", 
            'processed_by' => "INT(11) NULL",
            'reference_number' => "VARCHAR(100) NULL"
        ],
        'customers' => [
            'first_name' => "VARCHAR(100)", 
            'last_name' => "VARCHAR(100)", 
            'username' => "VARCHAR(50) NULL",
            'account_status' => "ENUM('active','inactive') DEFAULT 'active'",
            'house_no' => "VARCHAR(50)", 
            'street' => "VARCHAR(100)", 
            'barangay' => "VARCHAR(100)", 
            'city' => "VARCHAR(100)", 
            'province' => "VARCHAR(100)",
            'address' => "VARCHAR(255) NULL",
            'contact_number' => "VARCHAR(20) NULL",
            'profile_picture' => "VARCHAR(255) NULL"
        ],
        'complaints' => [
            'customer_id' => "INT(11) NULL",
            'response' => "TEXT NULL"
        ],
        'users' => [
            'customer_id' => "INT(11) NULL",
            'is_temp_password' => "TINYINT(1) DEFAULT 0"
        ]
    ];

    foreach ($table_cols as $table => $cols) {
        try {
            $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
            if ($stmt->rowCount() == 0) continue; // Skip if table doesn't exist yet

            $existing = $pdo->query("DESCRIBE `$table`")->fetchAll(PDO::FETCH_COLUMN);
            foreach ($cols as $col => $definition) {
                if (!in_array($col, $existing)) {
                    $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$col` $definition");
                }
            }
            
            if (in_array('user_id', $existing) && in_array('customer_id', $existing)) {
                $pdo->exec("UPDATE `$table` SET customer_id = user_id WHERE (customer_id IS NULL OR customer_id = 0) AND user_id IS NOT NULL");
            }
        } catch (Exception $e) { }
    }

    // Explicitly handle change_requests table
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS change_requests (
                id INT(11) NOT NULL AUTO_INCREMENT,
                customer_id INT(11) NOT NULL,
                account_id INT(11) DEFAULT NULL,
                request_type VARCHAR(30) NOT NULL,
                payload_json TEXT NOT NULL,
                reason TEXT DEFAULT NULL,
                status ENUM('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
                requested_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                reviewed_by INT(11) DEFAULT NULL,
                reviewed_at TIMESTAMP NULL DEFAULT NULL,
                admin_note TEXT DEFAULT NULL,
                PRIMARY KEY (id),
                KEY idx_change_requests_customer (customer_id),
                KEY idx_change_requests_status (status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
        ");
    } catch(Exception $e){}
    
    // Ensure status ENUM in bills is aligned
    try { $pdo->exec("ALTER TABLE bills MODIFY COLUMN status ENUM('Unpaid', 'Partially Paid', 'Paid', 'Overdue') DEFAULT 'Unpaid'"); } catch(Exception $e){}
}

function logActivity($user_id, $action, $target_table, $target_id, $description) {
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("INSERT INTO activity_logs (user_id, action, target_table, target_id, description) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$user_id, $action, $target_table, $target_id, $description]);
    } catch (PDOException $e) {
        error_log("Failed to log activity: " . $e->getMessage());
    }
}

function saveUploadedImage($field_name, $target_dir_abs, $prefix) {
    if (!isset($_FILES[$field_name]) || $_FILES[$field_name]['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $tmp_name = $_FILES[$field_name]['tmp_name'];
    $file_size = (int)$_FILES[$field_name]['size'];
    if ($file_size <= 0 || $file_size > 5 * 1024 * 1024) {
        throw new Exception("Image must be between 1 byte and 5MB.");
    }

    // Verify MIME type for security
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmp_name);
    $allowed_mimes = ['image/jpeg', 'image/png', 'image/jpg'];
    if (!in_array($mime, $allowed_mimes)) {
        throw new Exception("Invalid file type. Only JPG and PNG are allowed.");
    }

    $ext = strtolower(pathinfo($_FILES[$field_name]['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
        throw new Exception("Only JPG and PNG files are allowed.");
    }

    if (!is_dir($target_dir_abs) && !mkdir($target_dir_abs, 0777, true)) {
        throw new Exception("Unable to create upload directory.");
    }

    $filename = $prefix . '_' . uniqid() . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
    $target_file = rtrim($target_dir_abs, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmp_name, $target_file)) {
        throw new Exception("Failed to upload image.");
    }
    return $filename;
}
?>
