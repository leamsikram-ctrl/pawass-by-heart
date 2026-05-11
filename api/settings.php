<?php
// api/settings.php
require_once 'utils.php';

requireLogin();

$action = $_GET['action'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    // Both users and admins can view settings
    try {
        $stmt = $pdo->query("SELECT setting_key, setting_value, description FROM settings");
        $settings = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        sendResponse(200, $settings, 'Settings fetched successfully.');
    } catch (PDOException $e) {
        sendResponse(500, null, 'Database error: ' . $e->getMessage());
    }
} elseif ($_SERVER['REQUEST_METHOD'] === 'PUT') {
    // Only admin can update settings
    requireAdmin();
    $input = getJsonInput();
    
    if (empty($input)) {
        sendResponse(400, null, 'No settings provided to update.');
    }

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = ?");
        
        $updated = 0;
        foreach ($input as $key => $value) {
            $stmt->execute([$value, $key]);
            if ($stmt->rowCount() > 0) {
                $updated++;
            } else {
                // If the setting doesn't exist, we might want to insert it, but let's stick to update for now
                $checkStmt = $pdo->prepare("SELECT setting_key FROM settings WHERE setting_key = ?");
                $checkStmt->execute([$key]);
                if (!$checkStmt->fetch()) {
                    $insertStmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
                    $insertStmt->execute([$key, $value]);
                    $updated++;
                }
            }
        }
        
        $pdo->commit();
        sendResponse(200, ['updated_count' => $updated], 'Settings updated successfully.');
    } catch (PDOException $e) {
        $pdo->rollBack();
        sendResponse(500, null, 'Database error: ' . $e->getMessage());
    }
}

sendResponse(404, null, 'Endpoint or action not found.');
?>
