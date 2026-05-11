<?php
// api/complaints.php
require_once 'utils.php';

requireLogin();

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'list') {
        try {
            if (isAdmin()) {
                // Admin sees all complaints
                $stmt = $pdo->query("SELECT complaints.*, users.username, users.full_name FROM complaints JOIN users ON complaints.user_id = users.id ORDER BY submitted_at DESC");
                $complaints = $stmt->fetchAll();
            } else {
                // User sees only their complaints
                $stmt = $pdo->prepare("SELECT * FROM complaints WHERE user_id = ? ORDER BY submitted_at DESC");
                $stmt->execute([$_SESSION['user_id']]);
                $complaints = $stmt->fetchAll();
            }
            sendResponse(200, $complaints, 'Complaints fetched successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput() ?? [];
    
    // User submits complaint
    if ($action === 'add') {
        $subject = trim($input['subject'] ?? '');
        $description = trim($input['description'] ?? '');
        $photoPath = null;

        // If request contains an uploaded file (multipart/form-data)
        if (isset($_FILES['photo']) && $_FILES['photo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = __DIR__ . '/../uploads/complaints';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $tmpName = $_FILES['photo']['tmp_name'];
            $extension = pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION);
            $filename = uniqid('complaint_') . ($extension ? '.' . $extension : '');
            $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;

            if (move_uploaded_file($tmpName, $destination)) {
                // Store relative path for later use
                $photoPath = 'uploads/complaints/' . $filename;
            }
        }

        if (!$subject || !$description) {
            sendResponse(400, null, 'Subject and description are required.');
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO complaints (user_id, subject, description, photo_path) VALUES (?, ?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $subject, $description, $photoPath]);
            sendResponse(201, null, 'Complaint submitted successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = getJsonInput();
    
    // Admin updates complaint status
    if ($action === 'update') {
        requireAdmin();
        
        $complaintId = $input['id'] ?? null;
        $status = $input['status'] ?? null; // unresolved, processing, resolved
        $response = trim($input['response'] ?? '');
        
        if (!$complaintId || !$status) {
            sendResponse(400, null, 'Complaint ID and status are required.');
        }

        if (!in_array($status, ['Unresolved', 'Processing', 'Resolved'])) {
            sendResponse(400, null, 'Invalid status.');
        }

        try {
            if ($response !== '') {
                $stmt = $pdo->prepare("UPDATE complaints SET status = ?, response = ? WHERE id = ?");
                $stmt->execute([$status, $response, $complaintId]);
            } else {
                $stmt = $pdo->prepare("UPDATE complaints SET status = ? WHERE id = ?");
                $stmt->execute([$status, $complaintId]);
            }
            sendResponse(200, null, 'Complaint status updated successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if ($action === 'delete') {
        requireAdmin();
        $complaintId = $_GET['id'] ?? null;

        if (!$complaintId) {
            sendResponse(400, null, 'Complaint ID is required.');
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM complaints WHERE id = ?");
            $stmt->execute([$complaintId]);
            sendResponse(200, null, 'Complaint deleted successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
}

sendResponse(404, null, 'Endpoint or action not found.');
?>
