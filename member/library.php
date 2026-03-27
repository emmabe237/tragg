<?php
/**
 * Member Library Page
 * Church Digital Library System
 */

require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require login to access library
if (!isLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$pageTitle = 'Library';

// Get categories
try {
    $stmt = $pdo->query("SELECT * FROM categories ORDER BY name");
    $categories = $stmt->fetchAll();
} catch (PDOException $e) {
    $categories = [];
}

// Get bookmarked resources for current user
$bookmarkedIds = [];
if (isLoggedIn()) {
    try {
        $stmt = $pdo->prepare("SELECT resource_id FROM bookmarks WHERE user_id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        $bookmarks = $stmt->fetchAll();
        $bookmarkedIds = array_column($bookmarks, 'resource_id');
    } catch (PDOException $e) {
        $bookmarkedIds = [];
    }
}

// Get filter parameters
$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : null;
$search = sanitize($_GET['search'] ?? '');
$fileType = sanitize($_GET['type'] ?? '');
$sortBy = sanitize($_GET['sort'] ?? 'newest');

// Build query
$where = [];
$params = [];

if ($categoryId) {
    $where[] = 'r.category_id = ?';
    $params[] = $categoryId;
}

if ($search) {
    $where[] = '(r.title LIKE ? OR r.description LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($fileType) {
    $where[] = 'r.file_type = ?';
    $params[] = $fileType;
}

$whereClause = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Sort options
$sortOptions = [
    'newest' => 'r.created_at DESC',
    'oldest' => 'r.created_at ASC',
    'title_asc' => 'r.title ASC',
    'title_desc' => 'r.title DESC',
    'popular' => 'r.view_count DESC'
];

$orderBy = $sortOptions[$sortBy] ?? 'r.created_at DESC';

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 12;
$offset = ($page - 1) * $limit;

// Get total resources
try {
    $countSql = "SELECT COUNT(*) FROM resources r $whereClause";
    $stmt = $pdo->prepare($countSql);
    $stmt->execute($params);
    $totalResources = $stmt->fetch()['COUNT(*)'];
    $totalPages = ceil($totalResources / $limit);
} catch (PDOException $e) {
    $totalResources = 0;
    $totalPages = 0;
}

// Get resources
try {
    $sql = "
        SELECT r.*, c.name as category_name, u.name as uploader_name 
        FROM resources r 
        LEFT JOIN categories c ON r.category_id = c.id 
        LEFT JOIN users u ON r.uploaded_by = u.id 
        $whereClause
        ORDER BY $orderBy 
        LIMIT $limit OFFSET $offset
    ";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $resources = $stmt->fetchAll();
} catch (PDOException $e) {
    $resources = [];
}

include '../includes/header.php';
?>

<div class="page-header">
    <h1 class="page-title">Vision Page</h1>
    <div class="page-breadcrumb">
        <a href="../index.php">Home</a>
        <i class="fas fa-chevron-right"></i>
        <span>Library</span>
    </div>
</div>

<div class="container">
    <!-- Filters -->
    <div class="filters">
        <div class="filter-group" style="flex: 2;">
            <label><i class="fas fa-search"></i> Search</label>
            <form method="GET" action="" class="search-box">
                <?php if ($categoryId): ?>
                <input type="hidden" name="category" value="<?php echo $categoryId; ?>">
                <?php endif; ?>
                <input type="text" name="search" placeholder="Search resources by title, description..." 
                       value="<?php echo htmlspecialchars($search); ?>" class="live-search">
                <i class="fas fa-search"></i>
            </form>
        </div>
        
        <div class="filter-group">
            <label><i class="fas fa-folder-open"></i> Category</label>
            <select class="form-control" onchange="filterByCategory(this.value)">
                <option value="">All Categories</option>
                <?php foreach ($categories as $category): ?>
                <option value="<?php echo $category['id']; ?>" 
                        <?php echo $categoryId === $category['id'] ? 'selected' : ''; ?>>
                    <?php echo htmlspecialchars($category['name']); ?>
                </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div class="filter-group">
            <label><i class="fas fa-file-alt"></i> Type</label>
            <select class="form-control" onchange="filterByType(this.value)">
                <option value="">All Types</option>
                <option value="document" <?php echo $fileType === 'document' ? 'selected' : ''; ?>>Documents</option>
                <option value="video" <?php echo $fileType === 'video' ? 'selected' : ''; ?>>Videos</option>
                <option value="image" <?php echo $fileType === 'image' ? 'selected' : ''; ?>>Images</option>
                <option value="audio" <?php echo $fileType === 'audio' ? 'selected' : ''; ?>>Audio</option>
                <option value="link" <?php echo $fileType === 'link' ? 'selected' : ''; ?>>Links</option>
            </select>
        </div>
        
        <div class="filter-group">
            <label><i class="fas fa-sort-amount-down"></i> Sort By</label>
            <select class="form-control" onchange="filterBySort(this.value)">
                <option value="newest" <?php echo $sortBy === 'newest' ? 'selected' : ''; ?>>Newest First</option>
                <option value="oldest" <?php echo $sortBy === 'oldest' ? 'selected' : ''; ?>>Oldest First</option>
                <option value="title_asc" <?php echo $sortBy === 'title_asc' ? 'selected' : ''; ?>>Title (A-Z)</option>
                <option value="title_desc" <?php echo $sortBy === 'title_desc' ? 'selected' : ''; ?>>Title (Z-A)</option>
                <option value="popular" <?php echo $sortBy === 'popular' ? 'selected' : ''; ?>>Most Popular</option>
            </select>
        </div>
    </div>
    
    <!-- Results Info -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
        <p style="color: var(--text-secondary); margin: 0;">
            Showing <?php echo count($resources); ?> of <?php echo $totalResources; ?> resources
        </p>
        
        <?php if ($categoryId || $search || $fileType): ?>
        <a href="library.php" class="btn btn-outline btn-sm">
            <i class="fas fa-times"></i> Clear Filters
        </a>
        <?php endif; ?>
    </div>
    
    <!-- Resources Grid -->
    <?php if (!empty($resources)): ?>
    <div class="resources-grid" id="resourcesContainer">
        <?php foreach ($resources as $resource): ?>
        <div class="resource-card">
            <div class="resource-thumbnail">
                <?php if ($resource['file_type'] === 'image'): ?>
                    <img src="../uploads/<?php echo htmlspecialchars($resource['file_path']); ?>" 
                         alt="<?php echo htmlspecialchars($resource['title']); ?>"
                         loading="lazy">
                <?php elseif ($resource['file_type'] === 'video' || $resource['file_type'] === 'link'): ?>
                    <?php 
                    // Get YouTube thumbnail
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
                    <button class="bookmark-btn <?php echo !isLoggedIn() ? 'disabled' : ''; ?> <?php echo in_array($resource['id'], $bookmarkedIds) ? 'active' : ''; ?>" 
                            data-id="<?php echo $resource['id']; ?>" title="<?php echo in_array($resource['id'], $bookmarkedIds) ? 'Remove bookmark' : 'Bookmark'; ?>">
                        <i class="<?php echo in_array($resource['id'], $bookmarkedIds) ? 'fas' : 'far'; ?> fa-bookmark"></i>
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    
    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
    <div class="pagination">
        <?php if ($page > 1): ?>
        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>">
            <i class="fas fa-chevron-left"></i>
        </a>
        <?php endif; ?>
        
        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <?php if ($i == 1 || $i == $totalPages || ($i >= $page - 1 && $i <= $page + 1)): ?>
            <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>"
               <?php echo $i == $page ? 'class="active"' : ''; ?>>
                <?php echo $i; ?>
            </a>
            <?php elseif ($i == $page - 2 || $i == $page + 2): ?>
            <span>...</span>
            <?php endif; ?>
        <?php endfor; ?>
        
        <?php if ($page < $totalPages): ?>
        <a href="?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>">
            <i class="fas fa-chevron-right"></i>
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    
    <?php else: ?>
    <div class="empty-state">
        <i class="fas fa-search"></i>
        <h3>No resources found</h3>
        <p>Try adjusting your search or filters</p>
        <a href="library.php" class="btn btn-primary">
            <i class="fas fa-redo"></i> Clear Filters
        </a>
    </div>
    <?php endif; ?>
</div>

<script>
function filterByCategory(categoryId) {
    const url = new URL(window.location.href);
    if (categoryId) {
        url.searchParams.set('category', categoryId);
    } else {
        url.searchParams.delete('category');
    }
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

function filterByType(type) {
    const url = new URL(window.location.href);
    if (type) {
        url.searchParams.set('type', type);
    } else {
        url.searchParams.delete('type');
    }
    url.searchParams.delete('page');
    window.location.href = url.toString();
}

function filterBySort(sort) {
    const url = new URL(window.location.href);
    url.searchParams.set('sort', sort);
    url.searchParams.delete('page');
    window.location.href = url.toString();
}
</script>

<?php include '../includes/footer.php'; ?>
