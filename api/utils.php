<?php
// api/utils.php
require_once __DIR__ . '/../config/db.php';

session_start();

function sendResponse($status, $data = null, $message = '') {
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => $status,
        'message' => $message,
        'data' => $data
    ]);
    exit();
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function isStaff() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'staff';
}

function requireLogin() {
    if (!isLoggedIn()) {
        sendResponse(401, null, 'Unauthorized access. Please login first.');
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        sendResponse(403, null, 'Forbidden. Admin access required.');
    }
}

function requireAdminOrStaff() {
    requireLogin();
    if (!isAdmin() && !isStaff()) {
        sendResponse(403, null, 'Forbidden. Admin or Staff access required.');
    }
}

// Get the raw POST data
function getJsonInput() {
    return json_decode(file_get_contents('php://input'), true);
}
?>
