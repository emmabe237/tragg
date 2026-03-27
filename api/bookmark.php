<?php
/**
 * Bookmark API
 * Church Digital Library System
 */

require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Please login to bookmark resources']);
    exit;
}

$resourceId = (int)($_POST['resource_id'] ?? 0);
$action = $_POST['action'] ?? 'add';

if (!$resourceId) {
    echo json_encode(['success' => false, 'message' => 'Invalid resource']);
    exit;
}

try {
    if ($action === 'add') {
        // Check if already bookmarked
        $stmt = $pdo->prepare("SELECT id FROM bookmarks WHERE user_id = ? AND resource_id = ?");
        $stmt->execute([$_SESSION['user_id'], $resourceId]);
        
        if (!$stmt->fetch()) {
            $stmt = $pdo->prepare("INSERT INTO bookmarks (user_id, resource_id) VALUES (?, ?)");
            $stmt->execute([$_SESSION['user_id'], $resourceId]);
        }
        
        echo json_encode(['success' => true, 'message' => 'Bookmark added']);
    } else {
        // Remove bookmark
        $stmt = $pdo->prepare("DELETE FROM bookmarks WHERE user_id = ? AND resource_id = ?");
        $stmt->execute([$_SESSION['user_id'], $resourceId]);
        
        echo json_encode(['success' => true, 'message' => 'Bookmark removed']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error']);
}
