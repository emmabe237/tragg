<?php
/**
 * Search API
 * Church Digital Library System
 */

require_once '../includes/db.php';

header('Content-Type: application/json');

$query = sanitize($_GET['q'] ?? '');

if (strlen($query) < 2) {
    echo json_encode(['success' => false, 'message' => 'Query too short']);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT r.id, r.title, r.file_type, c.name as category_name 
        FROM resources r 
        LEFT JOIN categories c ON r.category_id = c.id 
        WHERE r.title LIKE ? OR r.description LIKE ?
        ORDER BY r.view_count DESC 
        LIMIT 10
    ");
    $searchTerm = "%$query%";
    $stmt->execute([$searchTerm, $searchTerm]);
    $results = $stmt->fetchAll();
    
    $output = '<div style="max-height: 400px; overflow-y: auto;">';
    
    if (!empty($results)) {
        foreach ($results as $result) {
            $icon = getFileIcon($result['file_type']);
            $output .= '<a href="../member/view.php?id=' . $result['id'] . '" style="display: flex; align-items: center; gap: 1rem; padding: 0.75rem; border-bottom: 1px solid var(--border-color); transition: var(--transition);">';
            $output .= '<div style="width: 40px; height: 40px; display: flex; align-items: center; justify-content: center; background: var(--primary); color: white; border-radius: 50%;">';
            $output .= '<i class="fas fa-' . $icon . '"></i>';
            $output .= '</div>';
            $output .= '<div style="flex: 1;">';
            $output .= '<h5 style="margin: 0; font-size: 0.875rem;">' . htmlspecialchars($result['title']) . '</h5>';
            $output .= '<span style="font-size: 0.75rem; color: var(--text-light);">' . htmlspecialchars($result['category_name'] ?? '') . '</span>';
            $output .= '</div>';
            $output .= '</a>';
        }
    } else {
        $output .= '<div style="padding: 2rem; text-align: center; color: var(--text-light);">';
        $output .= '<i class="fas fa-search" style="font-size: 2rem; margin-bottom: 0.5rem;"></i>';
        $output .= '<p>No results found</p>';
        $output .= '</div>';
    }
    
    $output .= '</div>';
    
    echo json_encode(['success' => true, 'html' => $output]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Search error']);
}

function getFileIcon($type) {
    $icons = [
        'document' => 'file-pdf',
        'video' => 'video',
        'image' => 'image',
        'audio' => 'music',
        'link' => 'link'
    ];
    return $icons[$type] ?? 'file';
}
