<?php
/**
 * Download Resource
 * Church Digital Library System
 */

require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require login to download
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$resourceId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get resource
try {
    $stmt = $pdo->prepare("SELECT * FROM resources WHERE id = ? AND allow_download = 1");
    $stmt->execute([$resourceId]);
    $resource = $stmt->fetch();
    
    if (!$resource) {
        die('Resource not found or download not allowed');
    }
    
    // Update download count
    $stmt = $pdo->prepare("UPDATE resources SET download_count = download_count + 1 WHERE id = ?");
    $stmt->execute([$resourceId]);
    
    logActivity('download', 'Downloaded: ' . $resource['title']);
    
    // File path
    $filePath = dirname(__FILE__) . '/../uploads/' . $resource['file_path'];
    
    if (!file_exists($filePath)) {
        die('File not found');
    }
    
    // Get file info
    $fileName = $resource['file_path'];
    $fileSize = filesize($filePath);
    $mimeType = $resource['mime_type'] ?: 'application/octet-stream';
    
    // Clean output buffer
    if (ob_get_level()) {
        ob_end_clean();
    }
    
    // Set headers
    header('Content-Description: File Transfer');
    header('Content-Type: ' . $mimeType);
    header('Content-Disposition: attachment; filename="' . $resource['title'] . '.' . pathinfo($fileName, PATHINFO_EXTENSION) . '"');
    header('Content-Transfer-Encoding: binary');
    header('Expires: 0');
    header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
    header('Pragma: public');
    header('Content-Length: ' . $fileSize);
    
    // Read and output file
    readfile($filePath);
    exit;
    
} catch (PDOException $e) {
    die('Error processing download');
}
