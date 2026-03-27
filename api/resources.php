<?php
/**
 * Resources API
 * Church Digital Library System
 */

require_once '../includes/db.php';
require_once '../includes/auth.php';

$page = (int)($_GET['page'] ?? 1);
$category = (int)($_GET['category'] ?? 0);
$search = sanitize($_GET['search'] ?? '');
$action = $_GET['action'] ?? 'load_more';

$limit = 12;
$offset = ($page - 1) * $limit;

// Build query
$where = [];
$params = [];

if ($category) {
    $where[] = 'r.category_id = ?';
    $params[] = $category;
}

if ($search) {
    $where[] = '(r.title LIKE ? OR r.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

try {
    $sql = "
        SELECT r.*, c.name as category_name, u.name as uploader_name 
        FROM resources r 
        LEFT JOIN categories c ON r.category_id = c.id 
        LEFT JOIN users u ON r.uploaded_by = u.id 
        $whereClause
        ORDER BY r.created_at DESC 
        LIMIT $limit OFFSET $offset
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resources = $stmt->fetchAll();
    
    // Get bookmarked status if user is logged in
    $bookmarkedIds = [];
    if (isLoggedIn()) {
        $userId = $_SESSION['user_id'];
        $bookmarkStmt = $pdo->prepare("SELECT resource_id FROM bookmarks WHERE user_id = ?");
        $bookmarkStmt->execute([$userId]);
        $bookmarks = $bookmarkStmt->fetchAll();
        $bookmarkedIds = array_column($bookmarks, 'resource_id');
    }
    
    if (empty($resources)) {
        echo '';
        exit;
    }
    
    foreach ($resources as $resource):
?>
<div class="resource-card">
    <div class="resource-thumbnail">
        <?php if ($resource['file_type'] === 'image'): ?>
            <img src="../uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" 
                 alt="<?php echo htmlspecialchars($resource['title']); ?>"
                 loading="lazy">
        <?php elseif ($resource['file_type'] === 'video' || $resource['file_type'] === 'link'): ?>
            <?php 
            $thumb = '';
            $isYouTube = preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $resource['file_path'], $matches);
            if ($isYouTube) {
                $thumb = 'https://img.youtube.com/vi/' . $matches[1] . '/hqdefault.jpg';
            }
            ?>
            <?php if ($thumb): ?>
            <img src="<?php echo $thumb; ?>" alt="Video">
            <?php else: ?>
            <div class="resource-thumb-video">
                <i class="fas fa-video"></i>
            </div>
            <?php endif; ?>
            <a href="view.php?id=<?php echo $resource['id']; ?>" class="resource-play-btn">
                <i class="fas fa-play"></i>
            </a>
        <?php elseif ($resource['file_type'] === 'audio'): ?>
            <div class="resource-thumb-audio">
                <i class="fas fa-music"></i>
            </div>
            <a href="view.php?id=<?php echo $resource['id']; ?>" class="resource-play-btn">
                <i class="fas fa-play"></i>
            </a>
        <?php else: 
            // Document - show different icons based on file extension
            $ext = pathinfo($resource['file_path'], PATHINFO_EXTENSION);
            $docIcon = 'file-alt';
            $docClass = 'document';
            if (in_array($ext, ['pdf'])) { $docIcon = 'file-pdf'; $docClass = 'pdf'; }
            elseif (in_array($ext, ['doc', 'docx'])) { $docIcon = 'file-word'; $docClass = 'word'; }
            elseif (in_array($ext, ['xls', 'xlsx'])) { $docIcon = 'file-excel'; $docClass = 'excel'; }
            elseif (in_array($ext, ['ppt', 'pptx'])) { $docIcon = 'file-powerpoint'; $docClass = 'powerpoint'; }
        ?>
            <div class="resource-thumb-document <?php echo $docClass; ?>">
                <i class="fas fa-<?php echo $docIcon; ?>"></i>
            </div>
        <?php endif; ?>
        <span class="resource-type-badge <?php echo $resource['file_type']; ?>">
            <?php echo ucfirst($resource['file_type']); ?>
        </span>
    </div>
    <div class="resource-content">
        <span class="resource-category"><?php echo htmlspecialchars($resource['category_name'] ?? 'Uncategorized'); ?></span>
        <h3 class="resource-title">
            <a href="view.php?id=<?php echo $resource['id']; ?>">
                <?php echo htmlspecialchars($resource['title']); ?>
            </a>
        </h3>
        <p class="resource-description"><?php echo htmlspecialchars($resource['description'] ?? ''); ?></p>
        <div class="resource-meta">
            <span><i class="fas fa-calendar"></i> <?php echo date('M d, Y', strtotime($resource['created_at'])); ?></span>
            <span><i class="fas fa-eye"></i> <?php echo $resource['view_count']; ?></span>
        </div>
        <div class="resource-actions">
            <a href="view.php?id=<?php echo $resource['id']; ?>" class="btn btn-primary btn-sm">
                <i class="fas fa-eye"></i> View
            </a>
            <?php if ($resource['allow_download']): ?>
            <a href="download.php?id=<?php echo $resource['id']; ?>" class="btn btn-outline btn-sm" 
               onclick="trackDownload(<?php echo $resource['id']; ?>);">
                <i class="fas fa-download"></i> Download
            </a>
            <?php endif; ?>
            <button class="bookmark-btn <?php echo in_array($resource['id'], $bookmarkedIds) ? 'active' : ''; ?>" 
                    data-id="<?php echo $resource['id']; ?>" title="<?php echo in_array($resource['id'], $bookmarkedIds) ? 'Remove bookmark' : 'Bookmark'; ?>">
                <i class="<?php echo in_array($resource['id'], $bookmarkedIds) ? 'fas' : 'far'; ?> fa-bookmark"></i>
            </button>
        </div>
    </div>
</div>
<?php
    endforeach;
} catch (PDOException $e) {
    echo '';
}
