<?php
// api/users.php
require_once 'utils.php';

requireLogin();

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'list') {
        requireAdmin();
        try {
            $stmt = $pdo->query("SELECT id, username, role, status, full_name, contact_info, address, created_at FROM users");
            $users = $stmt->fetchAll();
            sendResponse(200, $users, 'Users fetched successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput();
    
    // Add user by admin
    if ($action === 'add') {
        requireAdmin();
        
        $username = trim($input['username'] ?? '');
        $password = $input['password'] ?? '';
        $role = $input['role'] ?? 'user';
        $fullName = trim($input['full_name'] ?? '');
        $contactInfo = trim($input['contact_info'] ?? '');
        $address = trim($input['address'] ?? '');

        if (!$username || !$password || !$fullName) {
            sendResponse(400, null, 'Username, password, and full name are required.');
        }

        try {
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                sendResponse(400, null, 'Username already exists.');
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role, full_name, contact_info, address) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $passwordHash, $role, $fullName, $contactInfo, $address]);

            sendResponse(201, null, 'User added successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = getJsonInput();

    // Update profile (Admin or Current User)
    if ($action === 'update') {
        $userId = $input['id'] ?? null;
        if (!$userId) {
            sendResponse(400, null, 'User ID is required.');
        }

        // Only admin can update other users.
        if (!isAdmin() && $_SESSION['user_id'] != $userId) {
            sendResponse(403, null, 'Forbidden.');
        }

        $fullName = trim($input['full_name'] ?? '');
        $contactInfo = trim($input['contact_info'] ?? '');
        $address = trim($input['address'] ?? '');
        $role = $input['role'] ?? null; // Only admin can change roles
        $status = $input['status'] ?? null; // Only admin can change status
        
        if (!$fullName) {
            sendResponse(400, null, 'Full name is required.');
        }

        try {
            if (isAdmin()) {
                $fields = ['full_name' => $fullName, 'contact_info' => $contactInfo, 'address' => $address];
                $params = [$fullName, $contactInfo, $address];
                $setParts = ['full_name = ?', 'contact_info = ?', 'address = ?'];
                
                if ($role) {
                    $setParts[] = 'role = ?';
                    $params[] = $role;
                }
                if ($status) {
                    $setParts[] = 'status = ?';
                    $params[] = $status;
                }

                $params[] = $userId;
                $sql = 'UPDATE users SET ' . implode(', ', $setParts) . ' WHERE id = ?';
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
            } else {
                $stmt = $pdo->prepare("UPDATE users SET full_name = ?, contact_info = ?, address = ? WHERE id = ?");
                $stmt->execute([$fullName, $contactInfo, $address, $userId]);
                
                if ($_SESSION['user_id'] == $userId) {
                    $_SESSION['full_name'] = $fullName; // Update session if it's the current user
                    $_SESSION['contact_info'] = $contactInfo;
                    $_SESSION['address'] = $address;
                }
            }
            sendResponse(200, null, 'User updated successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if ($action === 'delete') {
        requireAdmin();
        $userId = $_GET['id'] ?? null;

        if (!$userId) {
            sendResponse(400, null, 'User ID is required.');
        }
        
        if ($userId == $_SESSION['user_id']) {
            sendResponse(400, null, 'Cannot delete yourself.');
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            sendResponse(200, null, 'User deleted successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
}

sendResponse(404, null, 'Endpoint or action not found.');
?>
