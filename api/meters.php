<?php
// api/meters.php
require_once '../config/db.php';
require_once 'utils.php';

header('Content-Type: application/json');

// Check authentication
requireLogin();
$user = [
    'id' => $_SESSION['user_id'],
    'role' => $_SESSION['role']
];

$method = $_SERVER['REQUEST_METHOD'];

// Get all meters (admin only) or user's meter
if ($method === 'GET') {
    if ($user['role'] === 'admin') {
        // Admin gets all meters
        if (isset($_GET['user_id'])) {
            $stmt = $pdo->prepare("
                SELECT m.*, u.full_name, u.username, 
                       (SELECT reading_value FROM meter_readings mr WHERE mr.meter_id = m.id ORDER BY reading_date DESC LIMIT 1) as latest_reading
                FROM meters m 
                JOIN users u ON m.user_id = u.id 
                WHERE m.user_id = ?
            ");
            $stmt->execute([$_GET['user_id']]);
        } else {
            $stmt = $pdo->query("
                SELECT m.*, u.full_name, u.username,
                       (SELECT reading_value FROM meter_readings mr WHERE mr.meter_id = m.id ORDER BY reading_date DESC LIMIT 1) as latest_reading 
                FROM meters m 
                JOIN users u ON m.user_id = u.id 
                ORDER BY m.created_at DESC
            ");
        }
    } else {
        // User gets their own meters
        $stmt = $pdo->prepare("
            SELECT m.*, 
                   (SELECT reading_value FROM meter_readings mr WHERE mr.meter_id = m.id ORDER BY reading_date DESC LIMIT 1) as latest_reading
            FROM meters m 
            WHERE m.user_id = ?
        ");
        $stmt->execute([$user['id']]);
    }
    
    $meters = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // If fetching a single meter's maintenance history
    if (isset($_GET['id']) && isset($_GET['history'])) {
        $meterId = $_GET['id'];
        
        // Ensure user owns meter or is admin
        $hasAccess = false;
        if ($user['role'] === 'admin') {
            $hasAccess = true;
        } else {
            $checkStmt = $pdo->prepare("SELECT id FROM meters WHERE id = ? AND user_id = ?");
            $checkStmt->execute([$meterId, $user['id']]);
            if ($checkStmt->fetch()) {
                $hasAccess = true;
            }
        }

        if ($hasAccess) {
            $histStmt = $pdo->prepare("SELECT * FROM meters_maintenance WHERE meter_id = ? ORDER BY maintenance_date DESC");
            $histStmt->execute([$meterId]);
            $history = $histStmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'history' => $history]);
            exit;
        } else {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
    }
    
    echo json_encode(['success' => true, 'meters' => $meters]);
}

// Admin only actions below
if ($user['role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized. Admin access required.']);
    exit;
}

// Create new meter
if ($method === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Check if adding maintenance record
    if (isset($data['action']) && $data['action'] === 'add_maintenance') {
        if (!isset($data['meter_id']) || !isset($data['maintenance_date']) || !isset($data['description'])) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }

        try {
            $pdo->beginTransaction();

            $cost = isset($data['cost']) ? $data['cost'] : 0.00;
            $stmt = $pdo->prepare("INSERT INTO meters_maintenance (meter_id, maintenance_date, description, cost) VALUES (?, ?, ?, ?)");
            $stmt->execute([$data['meter_id'], $data['maintenance_date'], $data['description'], $cost]);
            
            // Update last_maintenance_date in meters table
            $updStmt = $pdo->prepare("UPDATE meters SET last_maintenance_date = ? WHERE id = ?");
            $updStmt->execute([$data['maintenance_date'], $data['meter_id']]);

            $pdo->commit();
            echo json_encode(['success' => true, 'message' => 'Maintenance record added']);
        } catch (PDOException $e) {
            $pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }

    // Check if adding meter reading
    if (isset($data['action']) && $data['action'] === 'add_reading') {
        if (!isset($data['meter_id']) || !isset($data['reading_date']) || !isset($data['reading_value'])) {
            echo json_encode(['success' => false, 'message' => 'Missing required fields']);
            exit;
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO meter_readings (meter_id, reading_date, reading_value) VALUES (?, ?, ?)");
            $stmt->execute([$data['meter_id'], $data['reading_date'], $data['reading_value']]);
            
            echo json_encode(['success' => true, 'message' => 'Meter reading added successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
        exit;
    }

    // Adding new meter
    if (!isset($data['user_id']) || !isset($data['meter_number']) || !isset($data['installation_date'])) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO meters (user_id, meter_number, installation_date, status) VALUES (?, ?, ?, ?)");
        $status = isset($data['status']) ? $data['status'] : 'active';
        $stmt->execute([$data['user_id'], $data['meter_number'], $data['installation_date'], $status]);
        echo json_encode(['success' => true, 'message' => 'Meter assigned successfully']);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { // Duplicate entry
            echo json_encode(['success' => false, 'message' => 'Meter number already exists']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
}

// Update meter
if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['id'])) {
        echo json_encode(['success' => false, 'message' => 'Meter ID is required']);
        exit;
    }

    $id = $data['id'];
    $updates = [];
    $params = [];

    if (isset($data['status'])) {
        $updates[] = "status = ?";
        $params[] = $data['status'];
    }
    
    if (isset($data['meter_number'])) {
        $updates[] = "meter_number = ?";
        $params[] = $data['meter_number'];
    }

    if (empty($updates)) {
        echo json_encode(['success' => false, 'message' => 'No fields to update']);
        exit;
    }

    $params[] = $id;
    $sql = "UPDATE meters SET " . implode(", ", $updates) . " WHERE id = ?";

    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        echo json_encode(['success' => true, 'message' => 'Meter updated successfully']);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) { 
            echo json_encode(['success' => false, 'message' => 'Meter number already exists']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
        }
    }
}

// Delete meter
if ($method === 'DELETE') {
    $data = json_decode(file_get_contents('php://input'), true);
    $id = isset($data['id']) ? $data['id'] : (isset($_GET['id']) ? $_GET['id'] : null);

    if (!$id) {
        echo json_encode(['success' => false, 'message' => 'Meter ID is required']);
        exit;
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM meters WHERE id = ?");
        $stmt->execute([$id]);
        echo json_encode(['success' => true, 'message' => 'Meter deleted successfully']);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>
