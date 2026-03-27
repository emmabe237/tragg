<?php
/**
 * Notifications API
 * Returns notifications for resources, bookmarks, activities, and comments
 */

header('Content-Type: application/json');
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Check if user is logged in
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

$action = $_GET['action'] ?? 'list';
$type = $_GET['type'] ?? 'activities';

switch ($action) {
    case 'list':
        try {
            $notifications = [];
            $count = 0;
            
            if ($type === 'resources' || $type === 'all') {
                // Get recent resources
                $stmt = $pdo->query("
                    SELECT r.id, r.title, r.file_type, r.created_at, u.name as uploader_name,
                           'resource' as type
                    FROM resources r
                    LEFT JOIN users u ON r.uploaded_by = u.id
                    ORDER BY r.created_at DESC
                    LIMIT 10
                ");
                $resources = $stmt->fetchAll();
                foreach ($resources as $r) {
                    $notifications[] = [
                        'id' => $r['id'],
                        'type' => 'resource',
                        'title' => $r['title'],
                        'description' => 'New resource uploaded by ' . ($r['uploader_name'] ?? 'Unknown'),
                        'icon' => 'fa-' . ($r['file_type'] === 'video' ? 'play' : ($r['file_type'] === 'audio' ? 'music' : ($r['file_type'] === 'image' ? 'image' : 'file'))),
                        'created_at' => $r['created_at']
                    ];
                }
            }
            
            if ($type === 'bookmarks' || $type === 'all') {
                // Get recent bookmarks (admin sees all, members see their own)
                if (isAdmin()) {
                    $stmt = $pdo->query("
                        SELECT b.id, r.title, b.created_at, u.name as user_name,
                               'bookmark' as type
                        FROM bookmarks b
                        JOIN resources r ON b.resource_id = r.id
                        LEFT JOIN users u ON b.user_id = u.id
                        ORDER BY b.created_at DESC
                        LIMIT 10
                    ");
                } else {
                    $stmt = $pdo->prepare("
                        SELECT b.id, r.title, b.created_at, u.name as user_name,
                               'bookmark' as type
                        FROM bookmarks b
                        JOIN resources r ON b.resource_id = r.id
                        LEFT JOIN users u ON b.user_id = u.id
                        WHERE b.user_id = ?
                        ORDER BY b.created_at DESC
                        LIMIT 10
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                }
                $bookmarks = $stmt->fetchAll();
                foreach ($bookmarks as $b) {
                    $notifications[] = [
                        'id' => $b['id'],
                        'type' => 'bookmark',
                        'title' => $b['title'],
                        'description' => isAdmin() ? 'Bookmarked by ' . ($b['user_name'] ?? 'Unknown') : 'You bookmarked this',
                        'icon' => 'fa-bookmark',
                        'created_at' => $b['created_at']
                    ];
                }
            }
            
            if ($type === 'activities' || $type === 'all') {
                // Get recent activity log
                $stmt = $pdo->query("
                    SELECT al.id, al.action, al.description, al.created_at, u.name as user_name,
                           'activity' as type
                    FROM activity_log al
                    LEFT JOIN users u ON al.user_id = u.id
                    ORDER BY al.created_at DESC
                    LIMIT 10
                ");
                $activities = $stmt->fetchAll();
                foreach ($activities as $a) {
                    $notifications[] = [
                        'id' => $a['id'],
                        'type' => 'activity',
                        'title' => ucwords(str_replace('_', ' ', $a['action'])),
                        'description' => $a['description'] ?? ($a['user_name'] ?? 'System'),
                        'icon' => 'fa-history',
                        'created_at' => $a['created_at']
                    ];
                }
            }
            
            // Comments - Admin only
            if ((isAdmin()) && ($type === 'comments' || $type === 'all')) {
                $stmt = $pdo->query("
                    SELECT c.id, c.comment, c.created_at, u.name as user_name, r.title as resource_title,
                           'comment' as type
                    FROM comments c
                    LEFT JOIN users u ON c.user_id = u.id
                    LEFT JOIN resources r ON c.resource_id = r.id
                    ORDER BY c.created_at DESC
                    LIMIT 10
                ");
                $comments = $stmt->fetchAll();
                foreach ($comments as $c) {
                    $notifications[] = [
                        'id' => $c['id'],
                        'type' => 'comment',
                        'title' => 'New Comment',
                        'description' => ($c['user_name'] ?? 'Unknown') . ' commented on ' . ($c['resource_title'] ?? 'Unknown'),
                        'comment' => substr($c['comment'], 0, 50) . (strlen($c['comment']) > 50 ? '...' : ''),
                        'icon' => 'fa-comment',
                        'created_at' => $c['created_at']
                    ];
                }
            }
            
            // Sort all notifications by date
            usort($notifications, function($a, $b) {
                return strtotime($b['created_at']) - strtotime($a['created_at']);
            });
            
            $count = count($notifications);
            $notifications = array_slice($notifications, 0, 20);
            
            echo json_encode([
                'success' => true, 
                'notifications' => $notifications,
                'count' => $count,
                'is_admin' => isAdmin()
            ]);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
        break;
        
    case 'delete':
        // Only allow admins to delete
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        $id = $_POST['id'] ?? null;
        $notificationType = $_POST['notification_type'] ?? 'activity';
        
        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'ID required']);
            exit;
        }
        
        try {
            if ($notificationType === 'activity') {
                $stmt = $pdo->prepare("DELETE FROM activity_log WHERE id = ?");
                $stmt->execute([$id]);
            } elseif ($notificationType === 'comment') {
                $stmt = $pdo->prepare("DELETE FROM comments WHERE id = ?");
                $stmt->execute([$id]);
            }
            echo json_encode(['success' => true, 'message' => 'Deleted successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Error deleting']);
        }
        break;
        
    case 'delete_multiple':
        // Only allow admins to delete
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        $ids = $_POST['ids'] ?? [];
        $notificationType = $_POST['notification_type'] ?? 'activity';
        
        if (empty($ids)) {
            echo json_encode(['success' => false, 'message' => 'No items selected']);
            exit;
        }
        
        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            if ($notificationType === 'activity') {
                $stmt = $pdo->prepare("DELETE FROM activity_log WHERE id IN ($placeholders)");
            } elseif ($notificationType === 'comment') {
                $stmt = $pdo->prepare("DELETE FROM comments WHERE id IN ($placeholders)");
            }
            $stmt->execute($ids);
            echo json_encode(['success' => true, 'message' => 'Deleted successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Error deleting']);
        }
        break;
        
    case 'clear':
        // Only allow admins to clear
        if (!isAdmin()) {
            echo json_encode(['success' => false, 'message' => 'Unauthorized']);
            exit;
        }
        
        $clearType = $_POST['clear_type'] ?? 'all';
        
        try {
            if ($clearType === 'all' || $clearType === 'activities') {
                $pdo->exec("TRUNCATE TABLE activity_log");
            }
            if ($clearType === 'all' || $clearType === 'comments') {
                $pdo->exec("DELETE FROM comments");
            }
            echo json_encode(['success' => true, 'message' => 'Cleared successfully']);
        } catch (PDOException $e) {
            echo json_encode(['success' => false, 'message' => 'Error clearing']);
        }
        break;
        
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
}
