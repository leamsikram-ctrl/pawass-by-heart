<?php
// api/auth.php
require_once 'database.php';
initSecureSession();

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';

if ($action === 'login') {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(["status" => "error", "message" => "Invalid request method"]);
        exit;
    }

    // Handle JSON input
    if (empty($_POST)) {
        $json = file_get_contents('php://input');
        $data = json_decode($json, true);
        if ($data) {
            $username = $data['username'] ?? '';
            $password = $data['password'] ?? '';
        }
    } else {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';
    }

    if (empty($username) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "Username and password are required"]);
        exit;
    }

    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT u.id, u.customer_id, u.password_hash, u.role, u.is_temp_password, u.status,
               CONCAT_WS(' ', c.first_name, c.last_name) as full_name, c.account_status
        FROM users u
        LEFT JOIN customers c ON u.customer_id = c.id
        WHERE u.username = ? AND u.status = 'active'
    ");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && ($user['role'] !== 'customer' || $user['account_status'] === 'active')) {
        if (password_verify($password, $user['password_hash'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['customer_id'] = $user['customer_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['username'] = $username;
            $_SESSION['full_name'] = $user['full_name'] ?: $username;
            $_SESSION['last_activity'] = time();
            
            echo json_encode([
                "status" => "success", 
                "role" => $user['role'],
                "requires_password_change" => (bool)$user['is_temp_password'],
                "data" => [
                    "id" => $user['id'],
                    "customer_id" => $user['customer_id'],
                    "username" => $username,
                    "role" => $user['role']
                ]
            ]);
        } else {
            echo json_encode(["status" => "error", "message" => "Invalid credentials"]);
        }
        exit;
    }

    echo json_encode(["status" => "error", "message" => "Invalid credentials or account inactive"]);
    exit;
}

if ($action === 'register') {
    echo json_encode(["status" => "error", "message" => "Self-registration is disabled. Please contact the administrator to create an account."]);
    exit;
}

if ($action === 'logout') {
    if (session_status() === PHP_SESSION_NONE) { session_start(); }
    session_unset();
    session_destroy();
    
    // Completely clear session cookie
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }

    if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
        header("Location: ../login.php");
        exit;
    }
    echo json_encode(["status" => "success"]);
    exit;
}

if ($action === 'check' || $action === 'me') {
    if (isset($_SESSION['role'])) {
        $_SESSION['last_activity'] = time();
        echo json_encode([
            "status" => "success", 
            "role" => $_SESSION['role'],
            "data" => [
                "id" => $_SESSION['user_id'] ?? $_SESSION['account_id'] ?? null,
                "username" => $_SESSION['username'],
                "role" => $_SESSION['role']
            ]
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Not logged in"]);
    }
    exit;
}

// Ensure the endpoint is valid
echo json_encode(["status" => "error", "message" => "Invalid action"]);
?>
