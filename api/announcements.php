<?php
// api/announcements.php
require_once 'utils.php';
require_once 'database.php';

$pdo = getDB();
$action = $_GET['action'] ?? '';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($action === 'latest') {
        try {
            $stmt = $pdo->query("SELECT id, title, content, created_at FROM announcements ORDER BY created_at DESC LIMIT 1");
            $ann = $stmt->fetch();
            echo json_encode(["status" => "success", "announcement" => $ann]);
            exit;
        } catch (Exception $e) {
            sendResponse(500, null, $e->getMessage());
        }
    }
    if ($action === 'list') {
        // Everyone can see announcements, even without login (or maybe requireLogin, PRD says users view them)
        // Let's require login just in case it's a private company system
        requireLogin();
        
        try {
            $stmt = $pdo->query("SELECT announcements.*, users.username FROM announcements LEFT JOIN users ON announcements.posted_by = users.id ORDER BY announcements.created_at DESC");
            $announcements = $stmt->fetchAll();
            sendResponse(200, $announcements, 'Announcements fetched successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = getJsonInput();
    
    if ($action === 'add') {
        requireAdminOrStaff();
        
        $title = trim($input['title'] ?? '');
        $content = trim($input['content'] ?? '');

        if (!$title || !$content) {
            sendResponse(400, null, 'Title and content are required.');
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO announcements (title, content, posted_by) VALUES (?, ?, ?)");
            $stmt->execute([$title, $content, $_SESSION['user_id']]);
            sendResponse(201, null, 'Announcement posted successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    $input = getJsonInput();
    
    if ($action === 'update') {
        requireAdminOrStaff();
        
        $announcementId = $input['id'] ?? null;
        $title = trim($input['title'] ?? '');
        $content = trim($input['content'] ?? '');
        
        if (!$announcementId || !$title || !$content) {
            sendResponse(400, null, 'Announcement ID, title, and content are required.');
        }

        try {
            $stmt = $pdo->prepare("UPDATE announcements SET title = ?, content = ? WHERE id = ?");
            $stmt->execute([$title, $content, $announcementId]);
            sendResponse(200, null, 'Announcement updated successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'DELETE') {
    if ($action === 'delete') {
        requireAdminOrStaff();
        $announcementId = $_GET['id'] ?? null;

        if (!$announcementId) {
            sendResponse(400, null, 'Announcement ID is required.');
        }

        try {
            $stmt = $pdo->prepare("DELETE FROM announcements WHERE id = ?");
            $stmt->execute([$announcementId]);
            sendResponse(200, null, 'Announcement deleted successfully.');
        } catch (PDOException $e) {
            sendResponse(500, null, 'Database error: ' . $e->getMessage());
        }
    }
}

sendResponse(404, null, 'Endpoint or action not found.');
?>
