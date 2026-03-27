<?php
/**
 * Bookmarks Page
 * Church Digital Library System
 */

require_once '../includes/db.php';
require_once '../includes/auth.php';

if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'My Bookmarks';

// Get bookmarked resources
try {
    $stmt = $pdo->prepare("
        SELECT r.*, c.name as category_name, b.created_at as bookmarked_at
        FROM bookmarks b
        JOIN resources r ON b.resource_id = r.id
        LEFT JOIN categories c ON r.category_id = c.id
        WHERE b.user_id = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $bookmarks = $stmt->fetchAll();
} catch (PDOException $e) {
    $bookmarks = [];
}

// Handle remove bookmark
if (isset($_POST['remove_bookmark'])) {
    $resourceId = (int)$_POST['resource_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM bookmarks WHERE user_id = ? AND resource_id = ?");
        $stmt->execute([$_SESSION['user_id'], $resourceId]);
        
        // Refresh page
        header('Location: bookmarks.php');
        exit;
    } catch (PDOException $e) {
        $error = "Failed to remove bookmark";
    }
}

include '../includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">My Bookmarks</h1>
    <div class="page-breadcrumb">
        <a href="../index.php">Home</a>
        <i class="fas fa-chevron-right"></i>
        <span>Bookmarks</span>
    </div>
</div>

<div class="container">
    <?php if (!empty($bookmarks)): ?>
    <div class="resources-grid">
        <?php foreach ($bookmarks as $bookmark): ?>
        <div class="resource-card">
            <div class="resource-thumbnail">
                <?php if ($bookmark['file_type'] === 'image'): ?>
                    <img src="../uploads/<?php echo htmlspecialchars($bookmark['file_path']); ?>" 
                         alt="<?php echo htmlspecialchars($bookmark['title']); ?>">
                <?php elseif ($bookmark['file_type'] === 'video' || $bookmark['file_type'] === 'link'): ?>
                    <?php 
                    // Get YouTube thumbnail
                    $thumb = '';
                    $isYouTube = preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $bookmark['file_path'], $matches);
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
                    <a href="view.php?id=<?php echo $bookmark['id']; ?>" class="resource-play-btn">
                        <i class="fas fa-play"></i>
                    </a>
                <?php elseif ($bookmark['file_type'] === 'audio'): ?>
                    <div class="resource-thumb-audio">
                        <i class="fas fa-music"></i>
                    </div>
                    <a href="view.php?id=<?php echo $bookmark['id']; ?>" class="resource-play-btn">
                        <i class="fas fa-play"></i>
                    </a>
                <?php else: 
                    // Document - show different icons based on file extension
                    $ext = pathinfo($bookmark['file_path'], PATHINFO_EXTENSION);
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
                <span class="resource-type-badge <?php echo $bookmark['file_type']; ?>">
                    <?php echo ucfirst($bookmark['file_type']); ?>
                </span>
            </div>
            <div class="resource-content">
                <span class="resource-category"><?php echo htmlspecialchars($bookmark['category_name'] ?? 'Uncategorized'); ?></span>
                <h3 class="resource-title">
                    <a href="view.php?id=<?php echo $bookmark['id']; ?>">
                        <?php echo htmlspecialchars($bookmark['title']); ?>
                    </a>
                </h3>
                <p class="resource-description"><?php echo htmlspecialchars($bookmark['description'] ?? ''); ?></p>
                <div class="resource-meta">
                    <span><i class="fas fa-calendar"></i> Bookmarked: <?php echo date('M d, Y', strtotime($bookmark['bookmarked_at'])); ?></span>
                </div>
                <div class="resource-actions">
                    <a href="view.php?id=<?php echo $bookmark['id']; ?>" class="btn btn-primary btn-sm">
                        <i class="fas fa-eye"></i> View
                    </a>
                    <form method="POST" style="display: inline;">
                        <input type="hidden" name="resource_id" value="<?php echo $bookmark['id']; ?>">
                        <button type="submit" name="remove_bookmark" class="btn btn-danger btn-sm">
                            <i class="fas fa-trash"></i> Remove
                        </button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-bookmark"></i>
        <h3>No bookmarks yet</h3>
        <p>Start browsing the library and bookmark resources you want to save</p>
        <a href="library.php" class="btn btn-primary">
            <i class="fas fa-book-open"></i> Browse Library
        </a>
    </div>
    <?php endif; ?>
</div>

<?php include '../includes/footer.php'; ?>
