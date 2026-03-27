<?php
/**
 * Download Tracking API
 * Church Digital Library System
 */

require_once '../includes/db.php';
require_once '../includes/auth.php';

header('Content-Type: application/json');

$resourceId = (int)($_POST['resource_id'] ?? 0);

if (!$resourceId) {
    echo json_encode(['success' => false]);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE resources SET download_count = download_count + 1 WHERE id = ?");
    $stmt->execute([$resourceId]);
    
    if (isLoggedIn()) {
        logActivity('download', 'Downloaded resource ID: ' . $resourceId);
    }
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false]);
}
