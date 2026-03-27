<?php
/**
 * View Tracking API
 * Church Digital Library System
 */

require_once '../includes/db.php';

header('Content-Type: application/json');

$resourceId = (int)($_POST['resource_id'] ?? 0);

if (!$resourceId) {
    echo json_encode(['success' => false]);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE resources SET view_count = view_count + 1 WHERE id = ?");
    $stmt->execute([$resourceId]);
    
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false]);
}
